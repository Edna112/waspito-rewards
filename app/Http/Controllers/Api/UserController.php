<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        // Access-token verification happens in the 'access.token' middleware
        // (routes/api.php), not here — an invalid/missing token never reaches
        // this method at all.
        $request->validate([
            'type' => ['sometimes', 'string', 'in:beginner-badge,top-fan-badge,super-fan-badge'],
            'points' => ['sometimes', 'integer', 'min:0'],
        ]);

        $users = User::query()
            ->when($request->filled('type'), fn ($query) => $query->where('current_badge', $request->string('type')))
            ->when($request->filled('points'), fn ($query) => $query->where('points', $request->integer('points')))
            ->get();

        return UserResource::collection($users);
    }
}
