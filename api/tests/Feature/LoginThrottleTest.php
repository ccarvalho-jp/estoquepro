<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'throttle@estoquepro.local',
            'password' => 'senha12345',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => 'throttle@estoquepro.local',
                'password' => 'senha-errada',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'email' => 'throttle@estoquepro.local',
            'password' => 'senha-errada',
        ])
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }
}