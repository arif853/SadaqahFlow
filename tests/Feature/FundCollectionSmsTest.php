<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\FundCollectionController;
use App\Models\User;
use App\Support\FundCollectionSmsMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use Xenon\LaravelBDSms\Facades\SMS;

class FundCollectionSmsTest extends TestCase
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
            $table->boolean('is_collected')->default(false);
            $table->timestamps();
        });
        Schema::connection('sqlite')->create('receives', function ($table) {
            $table->id();
            $table->string('khedmot_ids');
            $table->string('status');
            $table->unsignedBigInteger('collected_by')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_approval_commits_before_submitting_collection_sms(): void
    {
        $ids = $this->createCollection();
        $admin = $this->adminUser();
        $request = $this->adminRequest($admin, '/fund/receive/'.$ids['receive_id'].'/approve');

        Auth::shouldReceive('user')->twice()->andReturn($admin);
        SMS::shouldReceive('shoot')
            ->once()
            ->withArgs(function ($phone, $message) use ($ids) {
                $this->assertSame(0, DB::transactionLevel());
                $this->assertSame('01700000000', $phone);
                $this->assertSame(
                    FundCollectionSmsMessage::build(
                        \App\Models\Khedmot::with('member', 'program')->findOrFail($ids['khedmot_id'])
                    ),
                    $message
                );

                return true;
            })
            ->andReturn('provider response');

        $response = app(FundCollectionController::class)->approve($request, $ids['receive_id']);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('collected', DB::table('receives')->where('id', $ids['receive_id'])->value('status'));
        $this->assertTrue((bool) DB::table('khedmots')->where('id', $ids['khedmot_id'])->value('is_collected'));
    }

    public function test_non_admin_cannot_approve_and_trigger_bulk_sms(): void
    {
        $ids = $this->createCollection();
        $user = Mockery::mock(User::class);
        $user->shouldReceive('isAdminLevel')->once()->andReturn(false);
        $request = $this->adminRequest($user, '/fund/receive/'.$ids['receive_id'].'/approve');
        SMS::shouldReceive('shoot')->never();

        try {
            app(FundCollectionController::class)->approve($request, $ids['receive_id']);
            $this->fail('Non-admin approval should be forbidden.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_repeated_approval_does_not_send_duplicate_sms(): void
    {
        $ids = $this->createCollection();
        DB::table('receives')->where('id', $ids['receive_id'])->update(['status' => 'collected']);
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('isAdminLevel')->once()->andReturn(true);
        $request = $this->adminRequest($user, '/fund/receive/'.$ids['receive_id'].'/approve');
        SMS::shouldReceive('shoot')->never();

        $response = app(FundCollectionController::class)->approve($request, $ids['receive_id']);

        $this->assertSame(409, $response->getStatusCode());
    }

    private function createCollection(): array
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
            'is_collected' => false,
        ]);
        $receiveId = DB::table('receives')->insertGetId([
            'khedmot_ids' => (string) $khedmotId,
            'status' => 'pending',
        ]);

        return ['khedmot_id' => $khedmotId, 'receive_id' => $receiveId];
    }

    private function adminUser(): User
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->name = 'Admin';
        $user->shouldReceive('isAdminLevel')->once()->andReturn(true);

        return $user;
    }

    private function adminRequest(User $user, string $url): Request
    {
        $request = Request::create($url, 'POST');
        $request->setUserResolver(fn () => $user);

        return $request;
    }
}
