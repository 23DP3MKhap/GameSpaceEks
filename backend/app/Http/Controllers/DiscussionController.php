<?php

namespace App\Http\Controllers;

use App\Models\Discussion;
use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscussionController extends Controller
{
    public function index(int $id)
    {
        return Discussion::where('game_id', $id)
            ->with('user:id,username')
            ->withCount('messages')
            ->latest()
            ->latest('id')
            ->paginate(10);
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

    public function show(Discussion $discussion)
    {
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
