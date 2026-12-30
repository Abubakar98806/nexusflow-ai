<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PingTest extends TestCase
{
    public function test_ping_answers_without_auth_or_database(): void
    {
        // Any connection attempt would fail.
        config(['database.default' => 'unreachable', 'cache.default' => 'unreachable']);
        DB::purge();

        $this->getJson('/api/ping')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['status', 'service', 'time']);
        $this->call('HEAD', '/api/ping')->assertOk();
    }
}
