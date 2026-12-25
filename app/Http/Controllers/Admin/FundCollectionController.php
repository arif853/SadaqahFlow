<?php

namespace App\Http\Controllers\Admin;

use App\Models\Pay;
use App\Models\Member;
use App\Models\Khedmot;
use App\Models\Receive;
use Illuminate\Http\Request;
use App\Models\FundCollection;
use App\Support\FundCollectionSmsMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Xenon\LaravelBDSms\Handler\ParameterException;
use Xenon\LaravelBDSms\Handler\RenderException;
use Xenon\LaravelBDSms\Facades\SMS;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class FundCollectionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function receiveIndex()
    {
        $user = Auth::user();
        $fundCollections = Receive::with('submitor', 'collector', 'canceller', 'program')
            ->orderBy('created_at', 'desc')
            ->when(!$user->isAdminLevel(), fn ($query) => $query->where('submitted_by', $user->id))
            ->get();

        $khedmotIds = $fundCollections
            ->flatMap(fn ($fundCollection) => array_filter(array_map('trim', explode(',', $fundCollection->khedmot_ids ?? ''))))
            ->unique()
            ->values();
        $khedmotsById = Khedmot::with('member')->whereIn('id', $khedmotIds)->get()->keyBy('id');

        foreach ($fundCollections as $fundCollection) {
            $ids = array_filter(array_map('trim', explode(',', $fundCollection->khedmot_ids ?? '')));
            $fundCollection->khedmots = $khedmotsById->only($ids)->values();
        }

        return view('admin.fund_collection.receive.index', compact('fundCollections'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function receiveCreate()
    {
        $user = Auth::user();
        $khedmotsQuery = Khedmot::where('status', 1)->where('is_collected', 0);
        $membersQuery = Member::query();

        // exclude khedmots that are already included in existing receive requests (except canceled)
        $requestedIds = Receive::where('status', '<>', 'canceled')->pluck('khedmot_ids')
                ->filter()
                ->flatMap(function($ids){
                    return array_map('trim', explode(',', $ids));
                })->unique()->values()->toArray();

        if ($user->isAdminLevel()) {
            if (!empty($requestedIds)) {
                $khedmots = $khedmotsQuery->whereNotIn('id', $requestedIds)->get();
            } else {
                $khedmots = $khedmotsQuery->get();
            }
            $members = $membersQuery->get();
        }else{
            if (!empty($requestedIds)) {
                $khedmots = $khedmotsQuery->where('user_id', $user->id)->whereNotIn('id', $requestedIds)->get();
            } else {
                $khedmots = $khedmotsQuery->where('user_id', $user->id)->get();
            }
            $members = $user->memberAssigns()->get();
            // dd($members, $khedmots);
        }
        return view('admin.fund_collection.receive.receive', compact('khedmots', 'members'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function receive(Request $request): \Illuminate\Http\RedirectResponse
    {
        $fundCollectionData = $request->only([
            'date',
            'program_id',
            'other_program_name',
            'khedmot_amount',
            'manat_amount',
            'kollan_amount',
            'rent_amount',
            'total_amount',
            'comment',
        ]);

        $khedmotIds = explode(',', $request->khedmot_id);

        try {
            // Start a database transaction
            DB::beginTransaction();

            $fundCollectionData['submitted_by'] = Auth::user()->id;
            $fundCollectionData['submitted_at'] = now();
            $fundCollectionData['khedmot_ids'] = $request->khedmot_id;
            // dd($fundCollectionData);
            // Create a new fund collection
            Receive::create($fundCollectionData);
            // Commit the transaction
            DB::commit();

            // Redirect to the index page with a success message
            return redirect()->route('fund.receive.index')->with(
                'status', [
                'type' => 'success',
                'message' => 'খেদমত জমা পেন্ডিং রয়েছে।'
            ]
            );
        } catch (\Exception $e) {
            // Rollback the transaction if there is an error
            DB::rollback();

            // Log the error
            Log::error($e->getMessage());

            // Redirect back with an error message
            return redirect()->route('fund.receive.index')->with('status', [
                'type' => 'danger',
                'message' => 'খেদমত জমা পেন্ডিং রয়েছে।'. $e->getMessage(),
            ]);
        }
    }

    public function approve(Request $request, $id)
    {
        abort_unless($request->user()->isAdminLevel(), 403);

        $fundCollection = Receive::findOrFail($id);
        $khedmotsToNotify = collect();
        $alreadyProcessed = false;

        try {
            DB::transaction(function () use ($id, &$fundCollection, &$khedmotsToNotify, &$alreadyProcessed) {
                $fundCollection = Receive::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($fundCollection->status !== 'pending') {
                    $alreadyProcessed = true;
                    return;
                }

                $khedmotIds = array_filter(array_map('trim', explode(',', $fundCollection->khedmot_ids ?? '')));
                Khedmot::whereIn('id', $khedmotIds)->update(['is_collected' => true]);
                $khedmotsToNotify = Khedmot::with('member', 'program')->whereIn('id', $khedmotIds)->get();

                $fundCollection->status = 'collected';
                $fundCollection->collected_by = Auth::user()->id;
                $fundCollection->collected_at = now();
                $fundCollection->save();
            });

        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return response()->json([
                'message' => 'খেদমত গ্রহণ করা যায়নি। '.$e->getMessage()
            ], 500);
        }

        if ($alreadyProcessed) {
            return response()->json([
                'message' => 'এই জমাটি ইতিমধ্যে প্রক্রিয়া করা হয়েছে।',
                'status' => $fundCollection->status,
            ], 409);
        }

        $smsSubmitted = 0;
        $smsFailed = 0;
        foreach ($khedmotsToNotify as $khedmot) {
            $message = FundCollectionSmsMessage::build($khedmot);
            if ($message === null || !$khedmot->member->phone) {
                continue;
            }

            try {
                SMS::shoot($khedmot->member->phone, $message);
                $smsSubmitted++;
                Log::info('Collection SMS submitted to provider.', ['khedmot_id' => $khedmot->id]);
            } catch (ParameterException|RenderException $exception) {
                $smsFailed++;
                Log::warning('Collection SMS request failed.', [
                    'khedmot_id' => $khedmot->id,
                    'exception' => get_class($exception),
                ]);
            }
        }

        $message = 'খেদমত গ্রহণ করা সফল হয়েছে।';
        if ($smsFailed > 0) {
            $message .= " SMS পাঠানোর অনুরোধ ব্যর্থ: {$smsFailed}টি।";
        } elseif ($smsSubmitted > 0) {
            $message .= " {$smsSubmitted}টি SMS পাঠানোর অনুরোধ গেটওয়েতে জমা হয়েছে।";
        }

        return response()->json([
            'message' => $message,
            'status' => 'collected',
            'collector' => Auth::user()->name,
            'collected_at' => optional($fundCollection->collected_at)->format('d-M-Y h:i a'),
            'sms_submitted' => $smsSubmitted,
            'sms_failed' => $smsFailed,
        ]);

    }

    public function cancel($id)
    {
        try {
            $fundCollection = Receive::findOrFail($id);
            $khedmotIds = explode(',', $fundCollection->khedmot_ids);
            // Update the khedmot status to collected
            Khedmot::whereIn('id', $khedmotIds)->update([
                'is_collected' => false,
            ]);
            $fundCollection->canceled_by = Auth::user()->id;
            $fundCollection->canceled_at = now();
            $fundCollection->status = 'canceled';
            $fundCollection->save();
            session()->flash('status', [
                'type' => 'danger',
                'message' => 'খেদমত বাতিল করা হয়েছে।'
            ]);
            return response()->json(['status' => 'danger', 'message' => 'খেদমত বাতিল করা হয়েছে।', 'canceler' => Auth::user()->name, 'canceled_at' => optional($fundCollection->canceled_at)->format('d-M-Y h:i a')]);

        } catch (\Exception $e) {
            Log::error($e->getMessage());
            return redirect()->back()->with('status', [
                'type' => 'danger',
                'message' => 'খেদমত বাতিল করা যায়নি। '.$e->getMessage()
            ]);
        }

    }

    public function payIndex()
    {
        $pays = Pay::all();
        return view('admin.fund_collection.pay.index', compact('pays'));
    }

    public function payCreate()
    {
        $khedmots = Khedmot::where('status', 1)->where('is_collected', 1)->get();
        $receives = Receive::where('status', 'collected')->get();
        return view('admin.fund_collection.pay.pay', compact('khedmots', 'receives'));
    }

    public function pay(Request $request)
    {
        $paymentData = $request->only([
            'date',
            'pay_to',
            'khedmot_amount',
            'manat_amount',
            'kalyan_amount',
            'rent_amount',
            'total_paid',
            'left_amount',
            'comment',
        ]);

        try {
            // Start a database transaction
            \DB::beginTransaction();

            $paymentData['paid_by'] = Auth::user()->id;
            $paymentData['paid_at'] = now();

            // Create a new fund collection
            Pay::create($paymentData);

            // Commit the transaction
            \DB::commit();

            // Redirect to the index page with a success message
            return redirect()->route('fund.pay.index')->with(
                'status', [
                'type' => 'success',
                'message' => 'খেদমত প্রদান সফল হয়েছে।'
            ]
            );
        } catch (\Exception $e) {
            // Rollback the transaction if there is an error
            \DB::rollback();

            // Log the error
            \Log::error($e->getMessage());

            // Redirect back with an error message
            return redirect()->route('fund.pay.index')->with('status', [
                'type' => 'danger',
                'message' => 'খেদমত প্রদান অসফল হয়েছে'. $e->getMessage(),
            ]);
        }
    }
}
