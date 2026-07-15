<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'created_at' => $this->created_at,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
            // Assumes 'likes' is already eager-loaded by the caller
            // (CommentController) — using the relation as a collection here
            // instead of a fresh query avoids an N+1 per comment.
            'likes_count' => $this->likes->count(),
            'liked_by_current_user' => $this->likes->contains('user_id', $request->user()?->id),
            'is_own_comment' => $this->user_id === $request->user()?->id,
        ];
    }
}
