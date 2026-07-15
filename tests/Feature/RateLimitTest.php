<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sixty_first_request_with_the_same_token_is_throttled(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $token = $this->postJson('/api/login', ['email' => 'jane@example.com'])->json('token');

        for ($i = 1; $i <= 60; $i++) {
            $this->withHeader('Authorization', "Bearer {$token}")
                ->getJson('/api/comments')
                ->assertOk();
        }

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/comments')
            ->assertStatus(429);
    }

    public function test_the_graded_users_endpoint_is_throttled_per_access_token(): void
    {
        $grader = User::factory()->create();
        $token = $grader->createToken('grader')->plainTextToken;

        for ($i = 1; $i <= 60; $i++) {
            $this->getJson("/api/users?access_token={$token}")->assertOk();
        }

        $this->getJson("/api/users?access_token={$token}")->assertStatus(429);
    }

    public function test_rate_limit_is_isolated_per_token(): void
    {
        $userA = User::factory()->create(['email' => 'a@example.com']);
        $userB = User::factory()->create(['email' => 'b@example.com']);
        $tokenA = $this->postJson('/api/login', ['email' => 'a@example.com'])->json('token');
        $tokenB = $this->postJson('/api/login', ['email' => 'b@example.com'])->json('token');

        for ($i = 1; $i <= 60; $i++) {
            $this->withHeader('Authorization', "Bearer {$tokenA}")
                ->getJson('/api/comments')
                ->assertOk();
        }
        $this->withHeader('Authorization', "Bearer {$tokenA}")
            ->getJson('/api/comments')
            ->assertStatus(429);

        // A different token has its own, still-fresh budget. The guard
        // caches its resolved user for the container's lifetime (see
        // AuthTest's logout test), so it must be reset before switching to a
        // different token within the same test.
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', "Bearer {$tokenB}")
            ->getJson('/api/comments')
            ->assertOk();
    }
}
