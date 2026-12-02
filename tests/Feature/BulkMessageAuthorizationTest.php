<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\BulkController;
use App\Http\Requests\Bulkrequest;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BulkMessageAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Http::fake();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('authkey');
            $table->integer('status');
            $table->date('will_expire');
            $table->text('plan');
        });
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
        });
        Schema::create('apps', function (Blueprint $table) {
            $table->id();
            $table->string('key');
            $table->integer('user_id');
            $table->integer('device_id');
            $table->integer('status');
        });
        Schema::create('smstransactions', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->timestamps();
        });
        foreach ([1, 2] as $id) {
            DB::table('users')->insert(['id' => $id, 'authkey' => 'user-'.$id, 'status' => 1,
                'will_expire' => now()->addWeek()->toDateString(), 'plan' => '{"messages_limit":0}']);
            DB::table('devices')->insert(['id' => $id, 'user_id' => $id]);
            DB::table('apps')->insert(['id' => $id, 'key' => 'app-'.$id, 'user_id' => $id, 'device_id' => $id, 'status' => 1]);
        }
    }

    private function submit(string $authkey, string $appkey)
    {
        $request = Bulkrequest::create('/api/create-message', 'POST', ['authkey' => $authkey, 'appkey' => $appkey]);
        return (new BulkController)->submitRequest($request);
    }

    public function test_another_users_application_is_rejected(): void
    {
        $response = $this->submit('user-1', 'app-2');
        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('Invalid Auth and AppKey', $response->getData(true)['error']);
        Http::assertNothingSent();
    }

    public function test_another_users_device_is_rejected_even_if_the_app_owner_matches(): void
    {
        DB::table('apps')->where('id', 1)->update(['device_id' => 2]);
        $response = $this->submit('user-1', 'app-1');
        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('Invalid Auth and AppKey', $response->getData(true)['error']);
        Http::assertNothingSent();
    }

    public function test_invalid_user_credentials_are_rejected(): void
    {
        $response = $this->submit('invalid', 'app-1');
        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('Invalid Auth and AppKey', $response->getData(true)['error']);
        Http::assertNothingSent();
    }

    public function test_valid_ownership_continues_to_the_existing_quota_check(): void
    {
        $response = $this->submit('user-1', 'app-1');
        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('Maximum Monthly Messages Limit Exceeded', $response->getData(true)['message']);
        Http::assertNothingSent();
    }
}
