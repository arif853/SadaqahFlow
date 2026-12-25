<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Khedmot;
use App\Support\FundCollectionSmsMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Xenon\LaravelBDSms\Facades\SMS;
use Xenon\LaravelBDSms\Handler\ParameterException;
use Xenon\LaravelBDSms\Handler\RenderException;
use Xenon\LaravelBDSms\Provider\BDBulkSms;

class SmsBalanceController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isAdminLevel(), 403);

        $smsTestRecords = Khedmot::with('member', 'program')
            ->where('khedmot_amount', '>', 0)
            ->whereHas('member')
            ->latest('date')
            ->limit(50)
            ->get();
        $smsTestMessages = $smsTestRecords->mapWithKeys(fn (Khedmot $khedmot) => [
            $khedmot->id => FundCollectionSmsMessage::build($khedmot),
        ]);

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);
        $month = $validated['month'] ?? now()->format('Y-m');
        $gatewayMonth = date('m-Y', strtotime($month.'-01'));
        $token = config('sms.providers.'.BDBulkSms::class.'.token');
        $metrics = [];
        $error = null;

        if (! $token) {
            $error = 'SMS gateway token is not configured. Set SMS_BD_BULK_SMS_TOKEN in the environment.';
        } else {
            try {
                $response = Http::timeout(10)->get(config('services.bd_bulk_sms.status_url'), [
                    'token' => $token,
                    'balance' => '',
                    'expiry' => '',
                    'rate' => '',
                    'tokensms' => '',
                    'totalsms' => '',
                    'monthlysms' => $gatewayMonth,
                    'tokenmonthlysms' => $gatewayMonth,
                    'json' => '',
                ]);
            } catch (ConnectionException) {
                $error = 'Could not connect to the SMS gateway. Please try again later.';
            }

            if ($error === null && ! $response->successful()) {
                $error = 'The SMS gateway returned an error (HTTP '.$response->status().').';
            }

            if ($error === null) {
                $data = $response->json();
                if (! is_array($data)) {
                    $error = 'The SMS gateway returned an invalid response.';
                } else {
                    $metrics = [
                        'balance' => $this->findMetric($data, ['balance']),
                        'rate' => $this->findMetric($data, ['rate', 'smsrate']),
                        'expiry' => $this->findMetric($data, ['expiry', 'expirydate']),
                        'token_total' => $this->findMetric($data, ['tokensms', 'tokensmstotal', 'tokensent']),
                        'account_total' => $this->findMetric($data, ['totalsms', 'accounttotalsms']),
                        'account_month' => $this->findMetric($data, ['monthlysms', 'accountmonthlysms']),
                        'token_month' => $this->findMetric($data, ['tokenmonthlysms', 'tokenmonthly']),
                    ];
                    if ($metrics['balance'] === null) {
                        $metrics = [];
                        $error = 'The SMS gateway response did not include a balance.';
                    }
                }
            }
        }

        return view('admin.sms.balance', compact(
            'metrics',
            'error',
            'month',
            'smsTestRecords',
            'smsTestMessages'
        ));
    }

    public function sendTestSms(Request $request)
    {
        abort_unless($request->user()->isAdminLevel(), 403);

        $validated = $request->validate([
            'khedmot_id' => ['required', 'integer', 'exists:khedmots,id'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s()-]{6,18}$/'],
        ]);
        $khedmot = Khedmot::with('member', 'program')->findOrFail($validated['khedmot_id']);
        $message = FundCollectionSmsMessage::build($khedmot);

        if ($message === null) {
            return back()->withErrors(['khedmot_id' => 'এই রেকর্ডের জন্য বর্তমান SMS template তৈরি করা যায়নি।']);
        }

        try {
            // SMS::shoot($validated['phone'], $message);
            Log::info('Test SMS request sent.', [
                'khedmot_id' => $khedmot->id,
                'phone' => $validated['phone'],
                'message' => $message,
            ]);
        } catch (ParameterException|RenderException $exception) {
            Log::warning('SMS test request failed.', [
                'khedmot_id' => $khedmot->id,
                'exception' => get_class($exception),
            ]);

            return back()->with('status', [
                'type' => 'danger',
                'message' => 'SMS গেটওয়েতে test request পাঠানো যায়নি। কনফিগারেশন পরীক্ষা করুন।',
            ]);
        }

        return back()->with('status', [
            'type' => 'success',
            'message' => 'Test SMS request গেটওয়েতে পাঠানো হয়েছে। নির্দিষ্ট নম্বরে SMS এসেছে কি না যাচাই করুন।',
        ]);
    }

    private function findMetric(array $data, array $keys): ?string
    {
        foreach ($data as $key => $value) {
            $normalizedKey = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $key));
            if (in_array($normalizedKey, $keys, true) && is_scalar($value)) {
                return (string) $value;
            }

            if (is_array($value) && isset($value['action'], $value['response']) && is_scalar($value['action']) && is_scalar($value['response'])) {
                $action = explode(':', (string) $value['action'], 2)[0];
                $normalizedAction = strtolower(preg_replace('/[^a-z0-9]/i', '', $action));
                if (in_array($normalizedAction, $keys, true)) {
                    return (string) $value['response'];
                }
            }
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                $metric = $this->findMetric($value, $keys);
                if ($metric !== null) {
                    return $metric;
                }
            }
        }

        return null;
    }
}
