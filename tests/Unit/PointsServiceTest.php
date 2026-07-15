<?php

namespace Tests\Unit;

use App\Models\Comment;
use App\Models\Like;
use App\Models\User;
use App\Services\PointsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PointsServiceTest extends TestCase
{
    use RefreshDatabase;

    private PointsService $points;

    protected function setUp(): void
    {
        parent::setUp();

        $this->points = new PointsService;
    }

    public function test_first_comment_awards_fifty_points_and_beginner_badge(): void
    {
        $user = User::factory()->create();
        $comment = Comment::factory()->for($user)->create();

        $this->points->recordComment($user, $comment);

        $this->assertSame(50, $user->points);
        $this->assertSame(1, $user->comments_count);
        $this->assertSame(PointsService::BADGE_BEGINNER, $user->current_badge);
    }

    public function test_thirtieth_comment_awards_top_fan_badge(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 30; $i++) {
            $comment = Comment::factory()->for($user)->create();
            $this->points->recordComment($user, $comment);
        }

        $this->assertSame(50 + 2500, $user->points);
        $this->assertSame(30, $user->comments_count);
        $this->assertSame(PointsService::BADGE_TOP_FAN, $user->current_badge);
    }

    public function test_fiftieth_comment_awards_super_fan_badge(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 50; $i++) {
            $comment = Comment::factory()->for($user)->create();
            $this->points->recordComment($user, $comment);
        }

        $this->assertSame(50 + 2500 + 5000, $user->points);
        $this->assertSame(50, $user->comments_count);
        $this->assertSame(PointsService::BADGE_SUPER_FAN, $user->current_badge);
    }

    public function test_first_ten_likes_award_five_hundred_points_and_beginner_badge(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();

        for ($i = 1; $i <= 10; $i++) {
            $comment = Comment::factory()->for($author)->create();
            $like = Like::factory()->for($user)->for($comment)->create();
            $this->points->recordLike($user, $like);
        }

        $this->assertSame(500, $user->points);
        $this->assertSame(10, $user->likes_count);
        $this->assertSame(PointsService::BADGE_BEGINNER, $user->current_badge);
    }

    public function test_user_with_three_thousand_points_has_top_fan_badge(): void
    {
        $user = User::factory()->create(['points' => 3000]);

        $this->assertSame(PointsService::BADGE_TOP_FAN, $this->points->currentBadge($user));
    }

    public function test_next_badge_for_beginner_is_top_fan(): void
    {
        $user = User::factory()->create(['points' => 600]);

        $this->assertSame(PointsService::BADGE_TOP_FAN, $this->points->nextBadge($user));
    }

    public function test_next_badge_for_super_fan_is_null(): void
    {
        $user = User::factory()->create(['points' => 5000]);

        $this->assertNull($this->points->nextBadge($user));
    }

    public function test_next_badge_for_zero_points_is_beginner(): void
    {
        $user = User::factory()->create(['points' => 0]);

        $this->assertSame(PointsService::BADGE_BEGINNER, $this->points->nextBadge($user));
    }

    public function test_comment_milestone_can_jump_across_multiple_tiers_in_one_step(): void
    {
        $user = User::factory()->create();

        // 10 likes first (500 pts, beginner-badge), then jump straight from
        // comment #1 (50 pts) to comment #30 (+2500 pts = 3050 total),
        // crossing the beginner tier entirely in one milestone.
        $author = User::factory()->create();
        for ($i = 1; $i <= 10; $i++) {
            $comment = Comment::factory()->for($author)->create();
            $like = Like::factory()->for($user)->for($comment)->create();
            $this->points->recordLike($user, $like);
        }

        for ($i = 1; $i <= 30; $i++) {
            $comment = Comment::factory()->for($user)->create();
            $this->points->recordComment($user, $comment);
        }

        $this->assertSame(500 + 50 + 2500, $user->points);
        $this->assertSame(PointsService::BADGE_TOP_FAN, $user->current_badge);
    }

    public function test_deleting_a_comment_claws_back_its_points_and_badge(): void
    {
        $user = User::factory()->create();
        $comment = Comment::factory()->for($user)->create();
        $this->points->recordComment($user, $comment);

        $this->points->removeComment($user, $comment);

        $this->assertSame(0, $user->points);
        $this->assertSame(0, $user->comments_count);
        $this->assertNull($user->current_badge);
    }

    public function test_deleting_a_comment_below_a_milestone_drops_the_badge_it_granted(): void
    {
        $user = User::factory()->create();
        $comments = [];

        for ($i = 1; $i <= 30; $i++) {
            $comments[] = $comment = Comment::factory()->for($user)->create();
            $this->points->recordComment($user, $comment);
        }
        $this->assertSame(PointsService::BADGE_TOP_FAN, $user->current_badge);

        $this->points->removeComment($user, array_pop($comments));

        $this->assertSame(50, $user->points);
        $this->assertSame(29, $user->comments_count);
        $this->assertSame(PointsService::BADGE_BEGINNER, $user->current_badge);
    }

    public function test_unliking_claws_back_its_points_and_badge(): void
    {
        $user = User::factory()->create();
        $author = User::factory()->create();

        $lastLike = null;
        for ($i = 1; $i <= 10; $i++) {
            $comment = Comment::factory()->for($author)->create();
            $lastLike = Like::factory()->for($user)->for($comment)->create();
            $this->points->recordLike($user, $lastLike);
        }
        $this->assertSame(500, $user->points);

        $this->points->removeLike($user, $lastLike);

        $this->assertSame(0, $user->points);
        $this->assertSame(9, $user->likes_count);
        $this->assertNull($user->current_badge);
    }
}
