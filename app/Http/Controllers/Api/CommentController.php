<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Services\PointsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommentController extends Controller
{
    public function __construct(private readonly PointsService $points) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $comments = Comment::query()
            ->with(['user', 'likes'])
            ->latest()
            ->get();

        return CommentResource::collection($comments);
    }

    public function store(StoreCommentRequest $request): CommentResource
    {
        $user = $request->user();

        $comment = $user->comments()->create([
            'body' => $request->string('body'),
        ]);

        $this->points->recordComment($user, $comment);

        return new CommentResource($comment->load(['user', 'likes']));
    }

    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        $user = $request->user();

        abort_unless($comment->user_id === $user->id, 403);

        // Comment is soft-deleted, so the likes.comment_id cascade never
        // fires (that's an UPDATE, not a DELETE) — without this, every
        // liker's likes_count/points/badge would stay based on a like that
        // no longer points at a visible comment.
        foreach ($comment->likes()->with('user')->get() as $like) {
            $this->points->removeLike($like->user, $like);
            $like->delete();
        }

        $comment->delete();

        // Refreshed in case the author had liked their own comment above —
        // that would have already changed their likes_count/points in the DB
        // without this in-memory copy knowing.
        $this->points->removeComment($user->refresh(), $comment);

        return response()->json([], 204);
    }
}
