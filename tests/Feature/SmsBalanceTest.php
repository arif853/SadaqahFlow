<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SmsBalanceController;
use App\Models\Khedmot;
use App\Models\User;
use App\Support\FundCollectionSmsMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use Xenon\LaravelBDSms\Facades\SMS;

class SmsBalanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::connection('sqlite')->create('members', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('kollan_id');
            $table->string('phone')->nullable();
        });
        Schema::connection('sqlite')->create('program_types', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::connection('sqlite')->create('khedmots', function ($table) {
            $table->id();
            $table->foreignId('member_id');
            $table->unsignedBigInteger('program_id')->nullable();
            $table->decimal('khedmot_amount', 10, 2)->default(0);
            $table->decimal('manat_amount', 10, 2)->default(0);
            $table->date('date');
        });
    }

    public function test_admin_can_view_sms_gateway_metrics_for_a_selected_month(): void
    {
        config([
            'sms.providers.Xenon\\LaravelBDSms\\Provider\\BDBulkSms.token' => 'test-token',
            'services.bd_bulk_sms.status_url' => 'https://api.bdbulksms.net/g_api.php',
        ]);
        Http::fake([
            'api.bdbulksms.net/*' => Http::response([
                'response' => [
                    ['token' => 'masked-token', 'action' => 'balance', 'response' => '540'],
                    ['token' => 'masked-token', 'action' => 'expiry', 'response' => '25-03-2027'],
                    ['token' => 'masked-token', 'action' => 'rate', 'response' => '0.36'],
                    ['token' => 'masked-token', 'action' => 'tokensms', 'response' => '1141'],
                    ['token' => 'masked-token', 'action' => 'totalsms', 'response' => '1147'],
                    ['token' => 'masked-token', 'action' => 'monthlysms:2026-12', 'response' => '0'],
                    ['token' => 'masked-token', 'action' => 'tokenmonthlysms:2026-12', 'response' => '0'],
                ],
            ]),
        ]);

        $user = Mockery::mock(User::class);
        $user->shouldReceive('isAdminLevel')->once()->andReturn(true);
        $request = Request::create('/sms/balance?month=2026-12', 'GET');
        $request->setUserResolver(fn () => $user);

        $view = app(SmsBalanceController::class)->index($request);

        $this->assertSame('540', $view->getData()['metrics']['balance']);
        $this->assertSame('0.36', $view->getData()['metrics']['rate']);
        $this->assertSame('25-03-2027', $view->getData()['metrics']['expiry']);
        $this->assertSame('1141', $view->getData()['metrics']['token_total']);
        $this->assertSame('1147', $view->getData()['metrics']['account_total']);
        $this->assertSame('0', $view->getData()['metrics']['account_month']);
        $this->assertSame('0', $view->getData()['metrics']['token_month']);

        Http::assertSent(function ($request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);

            return $query['token'] === 'test-token'
                && $query['balance'] === ''
                && $query['monthlysms'] === '12-2026'
                && $query['tokenmonthlysms'] === '12-2026'
                && array_key_exists('json', $query);
        });
    }

    public function test_non_admin_cannot_view_sms_gateway_metrics(): void
    {
        $user = Mockery::mock(User::class);
        $user->shouldReceive('isAdminLevel')->once()->andReturn(false);
        $request = Request::create('/sms/balance', 'GET');
        $request->setUserResolver(fn () => $user);

        try {
            app(SmsBalanceController::class)->index($request);
            $this->fail('Non-admin access should be forbidden.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_admin_test_send_uses_the_selected_khedmot_template_for_one_number(): void
    {
        $memberId = DB::table('members')->insertGetId([
            'name' => 'Test Member',
            'kollan_id' => 'K-001',
            'phone' => '01700000000',
        ]);
        $programId = DB::table('program_types')->insertGetId(['name' => 'Test Program']);
        $khedmotId = DB::table('khedmots')->insertGetId([
            'member_id' => $memberId,
            'program_id' => $programId,
            'khedmot_amount' => 250,
            'manat_amount' => 10,
            'date' => '2026-12-25',
        ]);
        $khedmot = Khedmot::with('member', 'program')->findOrFail($khedmotId);
        $message = FundCollectionSmsMessage::build($khedmot);

        $user = Mockery::mock(User::class);
        $user->shouldReceive('isAdminLevel')->once()->andReturn(true);
        $request = Request::create('/sms/test-send', 'POST', [
            'khedmot_id' => $khedmotId,
            'phone' => '01700000001',
        ], [], [], ['HTTP_REFERER' => 'http://localhost/sms/balance']);
        $request->setUserResolver(fn () => $user);

        SMS::shouldReceive('shoot')
            ->once()
            ->with('01700000001', $message)
            ->andReturn('provider response');

        $response = app(SmsBalanceController::class)->sendTestSms($request);

        $this->assertSame(302, $response->getStatusCode());
    }
}
