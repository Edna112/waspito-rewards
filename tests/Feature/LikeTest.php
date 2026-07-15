<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\User;
use App\Services\PointsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_liking_a_comment_creates_a_like(): void
    {
        $author = User::factory()->create();
        $comment = Comment::factory()->for($author)->create();

        $liker = User::factory()->create();
        Sanctum::actingAs($liker);

        $response = $this->postJson("/api/comments/{$comment->id}/like");

        $response->assertCreated();
        $this->assertDatabaseHas('likes', ['user_id' => $liker->id, 'comment_id' => $comment->id]);
    }

    public function test_liking_the_same_comment_twice_is_rejected(): void
    {
        $author = User::factory()->create();
        $comment = Comment::factory()->for($author)->create();

        $liker = User::factory()->create();
        Sanctum::actingAs($liker);

        $this->postJson("/api/comments/{$comment->id}/like")->assertCreated();
        $this->postJson("/api/comments/{$comment->id}/like")->assertUnprocessable();

        $this->assertSame(1, $comment->likes()->count());
    }

    public function test_tenth_like_awards_points_and_badge(): void
    {
        $author = User::factory()->create();
        $liker = User::factory()->create();
        Sanctum::actingAs($liker);

        for ($i = 1; $i <= 10; $i++) {
            $comment = Comment::factory()->for($author)->create();
            $this->postJson("/api/comments/{$comment->id}/like")->assertCreated();
        }

        $this->assertSame(500, $liker->fresh()->points);
        $this->assertSame(PointsService::BADGE_BEGINNER, $liker->fresh()->current_badge);
    }

    public function test_unliking_deducts_its_points_and_badge(): void
    {
        $author = User::factory()->create();
        $liker = User::factory()->create();
        Sanctum::actingAs($liker);

        for ($i = 1; $i <= 10; $i++) {
            $comment = Comment::factory()->for($author)->create();
            $this->postJson("/api/comments/{$comment->id}/like")->assertCreated();
        }

        $lastComment = Comment::latest()->first();
        $this->deleteJson("/api/comments/{$lastComment->id}/like")->assertOk();

        $this->assertDatabaseMissing('likes', ['user_id' => $liker->id, 'comment_id' => $lastComment->id]);
        $this->assertSame(0, $liker->fresh()->points);
        $this->assertNull($liker->fresh()->current_badge);
    }
}
