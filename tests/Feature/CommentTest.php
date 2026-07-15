<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\User;
use App\Services\PointsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_comment_awards_points_and_badge(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/comments', ['body' => 'Hello world']);

        $response->assertCreated();
        $this->assertSame(50, $user->fresh()->points);
        $this->assertSame(PointsService::BADGE_BEGINNER, $user->fresh()->current_badge);
        $this->assertDatabaseHas('comments', ['user_id' => $user->id, 'body' => 'Hello world']);
    }

    public function test_creating_a_comment_requires_a_body(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/comments', []);

        $response->assertUnprocessable();
    }

    public function test_soft_deleted_comment_is_removed_from_listing(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $comment = Comment::factory()->for($user)->create();

        $this->deleteJson("/api/comments/{$comment->id}")->assertNoContent();

        $response = $this->getJson('/api/comments');
        $response->assertOk()->assertJsonMissing(['id' => $comment->id]);
        $this->assertSoftDeleted('comments', ['id' => $comment->id]);
    }

    public function test_deleting_a_comment_deducts_its_points(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->postJson('/api/comments', ['body' => 'Hello world'])->assertCreated();
        $comment = Comment::first();

        $this->deleteJson("/api/comments/{$comment->id}")->assertNoContent();

        $this->assertSame(0, $user->fresh()->points);
        $this->assertNull($user->fresh()->current_badge);
    }

    public function test_deleting_a_comment_claws_back_the_points_of_everyone_who_liked_it(): void
    {
        $author = User::factory()->create();
        Sanctum::actingAs($author);
        $this->postJson('/api/comments', ['body' => 'Hello world'])->assertCreated();
        $targetComment = Comment::first();

        $liker = User::factory()->create();
        Sanctum::actingAs($liker);

        // 9 likes on unrelated comments, then the target comment is the 10th
        // — the milestone that awards 500 pts / beginner-badge.
        for ($i = 1; $i <= 9; $i++) {
            $other = User::factory()->create();
            $comment = Comment::factory()->for($other)->create();
            $this->postJson("/api/comments/{$comment->id}/like")->assertCreated();
        }
        $this->postJson("/api/comments/{$targetComment->id}/like")->assertCreated();

        $this->assertSame(500, $liker->fresh()->points);
        $this->assertSame(PointsService::BADGE_BEGINNER, $liker->fresh()->current_badge);

        Sanctum::actingAs($author);
        $this->deleteJson("/api/comments/{$targetComment->id}")->assertNoContent();

        $this->assertSame(0, $liker->fresh()->points);
        $this->assertSame(9, $liker->fresh()->likes_count);
        $this->assertNull($liker->fresh()->current_badge);
        $this->assertDatabaseMissing('likes', ['user_id' => $liker->id, 'comment_id' => $targetComment->id]);
    }

    public function test_deleting_a_comment_the_author_liked_themself_claws_back_both(): void
    {
        $author = User::factory()->create();
        Sanctum::actingAs($author);
        $this->postJson('/api/comments', ['body' => 'Hello world'])->assertCreated();
        $comment = Comment::first();

        // 9 likes elsewhere, then the author likes their own comment as
        // their 10th like — exercising the case where the comment's author
        // and one of its likers are the same in-memory user.
        for ($i = 1; $i <= 9; $i++) {
            $other = User::factory()->create();
            $otherComment = Comment::factory()->for($other)->create();
            $this->postJson("/api/comments/{$otherComment->id}/like")->assertCreated();
        }
        $this->postJson("/api/comments/{$comment->id}/like")->assertCreated();

        $this->assertSame(50 + 500, $author->fresh()->points);

        $this->deleteJson("/api/comments/{$comment->id}")->assertNoContent();

        $this->assertSame(0, $author->fresh()->points);
        $this->assertSame(0, $author->fresh()->comments_count);
        $this->assertSame(9, $author->fresh()->likes_count);
        $this->assertNull($author->fresh()->current_badge);
    }

    public function test_a_user_cannot_delete_another_users_comment(): void
    {
        $owner = User::factory()->create();
        $comment = Comment::factory()->for($owner)->create();

        $other = User::factory()->create();
        Sanctum::actingAs($other);

        $this->deleteJson("/api/comments/{$comment->id}")->assertForbidden();
    }
}
