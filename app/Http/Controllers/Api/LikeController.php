<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Services\PointsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LikeController extends Controller
{
    public function __construct(private readonly PointsService $points) {}

    public function store(Request $request, Comment $comment): JsonResponse
    {
        $user = $request->user();

        // Checked explicitly (rather than letting the DB's unique constraint
        // reject it) so a duplicate like returns a clean 422 instead of an
        // unhandled QueryException/500.
        if ($comment->likes()->where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'comment' => 'You have already liked this comment.',
            ]);
        }

        $like = $comment->likes()->create(['user_id' => $user->id]);

        $this->points->recordLike($user, $like);

        return response()->json(['likes_count' => $comment->likes()->count()], 201);
    }

    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        $user = $request->user();

        $like = $comment->likes()->where('user_id', $user->id)->firstOrFail();
        $like->delete();

        $this->points->removeLike($user, $like);

        return response()->json(['likes_count' => $comment->likes()->count()], 200);
    }
}
