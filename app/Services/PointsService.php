<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Like;
use App\Models\User;

/**
 * Encapsulates the WASPI REWARDS point/badge rules.
 *
 * `comments_count`/`likes_count` on the user are live tallies (they decrease
 * when a comment is deleted or a like removed), and points/badge are always
 * recomputed from those two counts rather than accumulated incrementally —
 * this is what makes deleting a comment or unliking correctly claw back the
 * points/badge tied to a milestone that no longer holds, without needing to
 * track which specific milestones were previously awarded. Badges are
 * derived purely from the user's total points (see tierThresholds()), not
 * from which action produced them, so points from comments and likes share
 * one scale. The thresholds (1 / 2500 / 5000) are chosen so both the spec's
 * literal per-action rule (first comment = 50 pts = beginner-badge, first 10
 * likes = 500 pts = beginner-badge) and its explicit example (a user with
 * 3000 pts has top-fan-badge) hold simultaneously.
 */
class PointsService
{
    public const POINTS_FIRST_COMMENT = 50;

    public const POINTS_30_COMMENTS = 2500;

    public const POINTS_50_COMMENTS = 5000;

    public const POINTS_10_LIKES = 500;

    public const BADGE_BEGINNER = 'beginner-badge';

    public const BADGE_TOP_FAN = 'top-fan-badge';

    public const BADGE_SUPER_FAN = 'super-fan-badge';

    /**
     * Ordered ascending map of [points threshold => badge name].
     *
     * @return array<int, string>
     */
    public function tierThresholds(): array
    {
        return [
            1 => self::BADGE_BEGINNER,
            2500 => self::BADGE_TOP_FAN,
            5000 => self::BADGE_SUPER_FAN,
        ];
    }

    public function recordComment(User $user, Comment $comment): void
    {
        $user->increment('comments_count');
        $this->recalculate($user);
    }

    public function removeComment(User $user, Comment $comment): void
    {
        $user->decrement('comments_count');
        $this->recalculate($user);
    }

    public function recordLike(User $user, Like $like): void
    {
        $user->increment('likes_count');
        $this->recalculate($user);
    }

    public function removeLike(User $user, Like $like): void
    {
        $user->decrement('likes_count');
        $this->recalculate($user);
    }

    public function currentBadge(User $user): ?string
    {
        $badge = null;

        foreach ($this->tierThresholds() as $threshold => $name) {
            if ($user->points >= $threshold) {
                $badge = $name;
            }
        }

        return $badge;
    }

    public function nextBadge(User $user): ?string
    {
        foreach ($this->tierThresholds() as $threshold => $name) {
            if ($user->points < $threshold) {
                return $name;
            }
        }

        return null;
    }

    protected function pointsForComments(int $count): int
    {
        $points = 0;

        if ($count >= 1) {
            $points += self::POINTS_FIRST_COMMENT;
        }
        if ($count >= 30) {
            $points += self::POINTS_30_COMMENTS;
        }
        if ($count >= 50) {
            $points += self::POINTS_50_COMMENTS;
        }

        return $points;
    }

    protected function pointsForLikes(int $count): int
    {
        return $count >= 10 ? self::POINTS_10_LIKES : 0;
    }

    protected function recalculate(User $user): void
    {
        $user->points = $this->pointsForComments($user->comments_count) + $this->pointsForLikes($user->likes_count);
        $user->current_badge = $this->currentBadge($user);
        $user->save();
    }
}
