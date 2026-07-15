<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PointsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeToken(): string
    {
        $grader = User::factory()->create();

        return $grader->createToken('grader')->plainTextToken;
    }

    public function test_valid_token_via_query_param_returns_users_with_next_badge(): void
    {
        $token = $this->makeToken();
        $user = User::factory()->create([
            'points' => 3000,
            'current_badge' => PointsService::BADGE_TOP_FAN,
        ]);

        $response = $this->getJson("/api/users?access_token={$token}");

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $user->id,
            'points' => 3000,
            'current_badge' => PointsService::BADGE_TOP_FAN,
            'next_badge' => PointsService::BADGE_SUPER_FAN,
        ]);
    }

    public function test_valid_token_via_header_also_works(): void
    {
        $token = $this->makeToken();

        $response = $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/users');

        $response->assertOk();
    }

    public function test_missing_token_returns_unauthorized_with_no_user_data(): void
    {
        User::factory()->create();

        $response = $this->getJson('/api/users');

        $response->assertUnauthorized();
        $response->assertJsonMissing(['data']);
    }

    public function test_wrong_token_returns_unauthorized(): void
    {
        User::factory()->create();

        $response = $this->getJson('/api/users?access_token=not-a-real-token');

        $response->assertUnauthorized();
    }

    public function test_type_filter_returns_only_matching_users(): void
    {
        $token = $this->makeToken();
        User::factory()->create(['current_badge' => PointsService::BADGE_BEGINNER]);
        $topFan = User::factory()->create(['points' => 3000, 'current_badge' => PointsService::BADGE_TOP_FAN]);

        $response = $this->getJson("/api/users?access_token={$token}&type=top-fan-badge");

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $topFan->id);
    }

    public function test_points_filter_returns_only_matching_users(): void
    {
        $token = $this->makeToken();
        User::factory()->create(['points' => 100]);
        $exact = User::factory()->create(['points' => 3000, 'current_badge' => PointsService::BADGE_TOP_FAN]);

        $response = $this->getJson("/api/users?access_token={$token}&points=3000");

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $exact->id);
    }

    public function test_combined_filters(): void
    {
        $token = $this->makeToken();
        $match = User::factory()->create(['points' => 3000, 'current_badge' => PointsService::BADGE_TOP_FAN]);
        User::factory()->create(['points' => 3000, 'current_badge' => PointsService::BADGE_SUPER_FAN]);

        $response = $this->getJson("/api/users?access_token={$token}&points=3000&type=top-fan-badge");

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $match->id);
    }
}
