<?php

namespace App\Http\Controllers;

use App\Models\Discussion;
use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DiscussionController extends Controller
{
    public function index(Request $request, int $id)
    {
        $validated = $request->validate([
            'sort' => ['sometimes', Rule::in(['newest', 'popular', 'commented'])],
        ]);

        $query = Discussion::where('game_id', $id)
            ->with('user:id,username')
            ->withCount('messages');

        match ($validated['sort'] ?? 'newest') {
            'popular' => $query->orderByDesc('views_count'),
            'commented' => $query->orderByDesc('messages_count'),
            'newest' => null,
        };

        return $query->latest()->latest('id')->paginate(10);
    }

    public function store(Request $request, Game $game)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:100',
            'content' => 'required|string|max:1000',
        ]);

        $userId = $request->user()->id;

        return DB::transaction(function () use ($game, $validated, $userId) {
            $discussion = Discussion::create([
                'user_id' => $userId,
                'game_id' => $game->id,
                'title' => $validated['title'],
            ]);
            $discussion->messages()->create(['user_id' => $userId, 'content' => $validated['content']]);

            return $discussion;
        });
    }

    public function show(Request $request, Discussion $discussion)
    {
        $validated = $request->validate(['visitor_id' => 'nullable|uuid']);

        $userId = auth('sanctum')->id();
        $visitorId = $validated['visitor_id'] ?? null;
        $viewer = $userId ? "user:{$userId}" : ($visitorId ? "guest:{$visitorId}" : null);

        if ($viewer && Cache::add("discussion-view:{$discussion->id}:{$viewer}", true, now()->addDay())) {
            $discussion->increment('views_count');
        }

        return [
            'discussion' => $discussion->load(['user:id,username', 'game:id,title']),
            'messages' => $discussion->messages()
                ->with('user:id,username,avatar_url')
                ->oldest('id')
                ->paginate(20),
        ];
    }

    public function reply(Request $request, Discussion $discussion)
    {
        $validated = $request->validate(['content' => 'required|string|max:1000']);

        return $discussion->messages()
            ->create([...$validated, 'user_id' => $request->user()->id])
            ->load('user:id,username,avatar_url');
    }
}
