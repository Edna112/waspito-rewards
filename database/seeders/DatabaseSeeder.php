<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\User;
use App\Services\PointsService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * The plaintext grading access token. Fixed (not randomly generated) so
     * it stays valid and documentable across every `migrate:fresh --seed`.
     */
    public const GRADER_TOKEN_PLAINTEXT = 'waspi-grader-2026-demo-token';

    /**
     * Seed the application's database.
     *
     * Safe to run repeatedly (e.g. against production, where you don't want
     * `migrate:fresh`): the grader user's email is fixed and always created
     * first, so its existence is a reliable "has this already run" check —
     * without it, rerunning would hit unique-constraint errors on the seeded
     * emails and the grader token's hash, or worse, silently duplicate data
     * if those constraints weren't in place.
     */
    public function run(): void
    {
        if (User::where('email', 'grader@waspi.test')->exists()) {
            $this->command?->info('Already seeded — skipping. Use `migrate:fresh --seed` to reset and reseed from scratch.');

            return;
        }

        $points = new PointsService;

        $this->seedGraderToken();

        // 0 pts, no badge yet.
        User::factory()->create([
            'name' => 'Ada NoBadge',
            'email' => 'ada@waspi.test',
        ]);

        // First-ever-comment milestone: 50 pts / beginner-badge.
        $betty = User::factory()->create([
            'name' => 'Beginner Betty',
            'email' => 'betty@waspi.test',
        ]);
        $this->addComments($points, $betty, 1);

        // First-10-likes milestone: 500 pts / beginner-badge.
        $leo = User::factory()->create([
            'name' => 'Liker Leo',
            'email' => 'leo@waspi.test',
        ]);
        $author = User::factory()->create(['name' => 'Post Author', 'email' => 'author@waspi.test']);
        $this->addLikes($points, $leo, $author, 10);

        // Exactly 3000 points, matching the spec's literal test example
        // ("a user with 3000 pts has top-fan-badge"), set directly rather
        // than through milestone actions so the fixture hits the number
        // exactly (30 comments + 10 likes actually totals 3050 - see
        // Priya below for that realistic path).
        $tessa = User::factory()->create([
            'name' => 'Tessa TopFan',
            'email' => 'tessa@waspi.test',
            'points' => 3000,
        ]);
        $tessa->current_badge = $points->currentBadge($tessa);
        $tessa->save();

        // Realistic path through PointsService: 30 comments + 10 likes.
        $priya = User::factory()->create([
            'name' => 'Priya PowerUser',
            'email' => 'priya@waspi.test',
        ]);
        $this->addComments($points, $priya, 30);
        $this->addLikes($points, $priya, $author, 10);

        // 50+ comments milestone: 7550 pts / super-fan-badge.
        $sam = User::factory()->create([
            'name' => 'Sam SuperFan',
            'email' => 'sam@waspi.test',
        ]);
        $this->addComments($points, $sam, 50);

        // A few unrelated comments so the feed doesn't look empty.
        Comment::factory(5)->create();
    }

    private function seedGraderToken(): void
    {
        $grader = User::factory()->create([
            'name' => 'Grader Access',
            'email' => 'grader@waspi.test',
        ]);

        $tokenId = DB::table('personal_access_tokens')->insertGetId([
            'tokenable_type' => User::class,
            'tokenable_id' => $grader->id,
            'name' => 'grader-access',
            'token' => hash('sha256', self::GRADER_TOKEN_PLAINTEXT),
            'abilities' => json_encode(['*']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fullToken = "{$tokenId}|".self::GRADER_TOKEN_PLAINTEXT;

        $this->command?->info("Grader access token: {$fullToken}");
    }

    private function addComments(PointsService $points, User $user, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $comment = Comment::factory()->for($user)->create();
            $points->recordComment($user, $comment);
        }
    }

    private function addLikes(PointsService $points, User $user, User $commentAuthor, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $comment = Comment::factory()->for($commentAuthor)->create();
            $like = $comment->likes()->create(['user_id' => $user->id]);
            $points->recordLike($user, $like);
        }
    }
}
