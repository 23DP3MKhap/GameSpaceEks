<?php

namespace App\Http\Controllers;

use App\Services\CloudinaryClient;
use App\Services\IgdbClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Game;
use App\Models\ModerationLog;
use App\Models\Review;
use App\Models\UserGame;

class AdminController extends Controller
{
    public function getUsers(Request $request){
        $validated = $request->validate([
            'search' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,banned',
        ]);
        return User::select('id', 'username', 'email', 'bio', 'avatar_url', 'role', 'is_banned', 'created_at')
            ->when($validated['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query
                ->where('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('is_banned', $status === 'banned'))
            ->orderBy('id')
            ->paginate($this->perPage($request));
    }

    public function updateUser(Request $request, $id){
        $user = User::findOrFail($id);
        $validated = $request->validate([
            'username' => 'sometimes|string|max:20|regex:/^[a-zA-Z][a-zA-Z0-9]*$/|unique:users,username,' . $id,
            'email' => 'sometimes|email|max:50|unique:users,email,' . $id,
            'bio' => 'sometimes|nullable|string|max:250',
            'role' => 'sometimes|in:user,admin',
        ]);
        if (($validated['role'] ?? null) === 'user' && $request->user()->id == $id) {
            return response()->json(['message' => 'Nevar noņemt sev administratora lomu'], 403);
        }
        $user->forceFill($validated);
        $this->withLog($user->isDirty('role') ? 'role_change' : 'content_edit', 'user', $user->id, fn () => $user->save());
    }

    public function deleteUser(Request $request, CloudinaryClient $cloudinary, $id){
        if ($request->user()->id == $id) {
            return response()->json(['message' => 'Nevar dzēst savu kontu'], 403);
        }
        $user = User::findOrFail($id);
        $this->withLog('content_delete', 'user', $user->id, function () use ($user, $cloudinary) {
            if ($user->avatar_url) {
                $cloudinary->deleteAvatar($user->id);
            }
            $user->tokens()->delete();
            $user->delete();
        });
    }

    public function deleteUserAvatar(CloudinaryClient $cloudinary, $id){
        $user = User::findOrFail($id);
        $this->withLog('content_delete', 'avatar', $user->id, function () use ($user, $cloudinary) {
            $cloudinary->deleteAvatar($user->id);
            $user->forceFill(['avatar_url' => null])->save();
        });
    }

    public function banUser(Request $request, $id){
        if ($request->user()->id == $id) {
            return response()->json(['message' => 'Nevar bloķēt savu kontu'], 403);
        }
        $user = User::findOrFail($id);
        $this->withLog('ban', 'user', $user->id, function () use ($user) {
            $user->forceFill(['is_banned' => true])->save();
            $user->tokens()->delete();
        });
    }

    public function unbanUser($id){
        $user = User::findOrFail($id);
        $this->withLog('unban', 'user', $user->id, fn () => $user->forceFill(['is_banned' => false])->save());
    }

    public function getGames(Request $request){
        return Game::select('id', 'title', 'developer', 'publisher', 'release_date', 'cover_url', 'description', 'is_hidden')
            ->orderBy('id')
            ->paginate($this->perPage($request));
    }

    public function updateGame(Request $request, $id){
        $game = Game::findOrFail($id);
        $validated = $request->validate([
            'title' => 'sometimes|string|max:100',
            'developer' => 'sometimes|nullable|string|max:50',
            'publisher' => 'sometimes|nullable|string|max:50',
            'release_date' => 'sometimes|nullable|date',
            'cover_url' => 'sometimes|nullable|url|max:250',
            'description' => 'sometimes|nullable|string|max:1000',
        ]);
        $this->withLog('game_update', 'game', $game->id, fn () => $game->update($validated));
    }

    public function hideGame($id){
        $game = Game::findOrFail($id);
        $this->withLog('game_hide', 'game', $game->id, fn () => $game->forceFill(['is_hidden' => true])->save());
    }

    public function showGame($id){
        $game = Game::findOrFail($id);
        $this->withLog('game_show', 'game', $game->id, fn () => $game->forceFill(['is_hidden' => false])->save());
    }

    public function refreshGame(IgdbClient $igdb, $id){
        $game = Game::findOrFail($id);
        $this->withLog('game_update', 'game', $game->id, fn () => abort_unless(Game::importFromIgdb($igdb, $game->id), 404));
    }

    public function deleteGame($id){
        $game = Game::findOrFail($id);
        $this->withLog('game_delete', 'game', $game->id, fn () => $game->delete());
    }

    public function getReviews(Request $request){
        return Review::with(['user:id,username', 'game:id,title'])
            ->orderBy('id')
            ->paginate($this->perPage($request));
    }

    public function deleteReview($id){
        $review = Review::findOrFail($id);
        $this->withLog('content_delete', 'review', $review->id, fn () => $review->delete());
    }

    public function deleteUserCollection($id){
        $user = User::findOrFail($id);
        $this->withLog('content_delete', 'collection', $user->id, fn () => UserGame::where('user_id', $user->id)->delete());
    }

    private function withLog(string $action, string $targetType, int $targetId, callable $change){
        DB::transaction(function () use ($action, $targetType, $targetId, $change) {
            $change();
            ModerationLog::create([
                'admin_id' => auth()->id(),
                'action_type' => $action,
                'target_type' => $targetType,
                'target_id' => $targetId,
            ]);
        });
    }

    private function perPage(Request $request){
        return $request->validate(['per_page' => 'sometimes|integer|min:1|max:100'])['per_page'] ?? 25;
    }
}
