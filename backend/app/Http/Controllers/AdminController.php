<?php

namespace App\Http\Controllers;

use App\Jobs\SendEmail;
use App\Services\CloudinaryClient;
use App\Services\IgdbClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\Game;
use App\Models\Discussion;
use App\Models\DiscussionMessage;
use App\Models\GameList;
use App\Models\ModerationLog;
use App\Models\Report;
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
        $this->withLog('ban', 'user', $user->id, fn () => $this->ban($user));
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

    public function updateReview(Request $request, $id){
        $review = Review::findOrFail($id);
        $validated = $request->validate([
            'title' => 'required|string|max:50',
            'content' => 'required|string|min:10|max:500',
        ]);
        $this->withLog('content_edit', 'review', $review->id, fn () => $review->update($validated));
    }

    public function deleteReview($id){
        $review = Review::findOrFail($id);
        $this->withLog('content_delete', 'review', $review->id, fn () => $review->delete());
    }

    public function updateDiscussion(Request $request, $id){
        $discussion = Discussion::findOrFail($id);
        $validated = $request->validate(['title' => 'required|string|max:100']);
        $this->withLog('content_edit', 'discussion', $discussion->id, fn () => $discussion->update($validated));
    }

    public function deleteDiscussion($id){
        $discussion = Discussion::findOrFail($id);
        $this->withLog('content_delete', 'discussion', $discussion->id, fn () => $discussion->delete());
    }

    public function updateMessage(Request $request, $id){
        $message = DiscussionMessage::findOrFail($id);
        $validated = $request->validate(['content' => 'required|string|max:1000']);
        $this->withLog('content_edit', 'discussion_message', $message->id, fn () => $message->update($validated));
    }

    public function deleteMessage($id){
        $message = DiscussionMessage::findOrFail($id);
        $this->withLog('content_delete', 'discussion_message', $message->id, fn () => $message->delete());
    }

    public function updateList(Request $request, $id){
        $list = GameList::findOrFail($id);
        $validated = $request->validate([
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ]);
        $this->withLog('content_edit', 'list', $list->id, fn () => $list->update($validated));
        return $list;
    }

    public function deleteList($id){
        $list = GameList::findOrFail($id);
        $this->withLog('content_delete', 'list', $list->id, fn () => $list->delete());
    }

    public function deleteListNote($id, $gameId){
        $list = GameList::findOrFail($id);
        $list->games()->findOrFail($gameId);
        $this->withLog('content_delete', 'list', $list->id, fn () => $list->games()->updateExistingPivot($gameId, ['note' => null]));
    }

    public function deleteUserCollection($id){
        $user = User::findOrFail($id);
        $this->withLog('content_delete', 'collection', $user->id, fn () => UserGame::where('user_id', $user->id)->delete());
    }

    public function deleteCollectionNote($id, $gameId){
        $user = User::findOrFail($id);
        $entry = UserGame::where('user_id', $user->id)->where('game_id', $gameId);
        abort_unless($entry->exists(), 404);
        $this->withLog('content_delete', 'collection', $user->id, fn () => $entry->update(['note' => null]));
    }

    public function getReports(Request $request){
        $status = $request->validate(['status' => 'sometimes|in:new,approved,rejected'])['status'] ?? 'new';

        $groups = Report::select('target_type', 'target_id')
            ->selectRaw('COUNT(*) as reports_count')
            ->where('status', $status)
            ->groupBy('target_type', 'target_id')
            ->orderByDesc('reports_count')
            ->orderByRaw('MIN(created_at)')
            ->paginate($this->perPage($request));

        $reports = Report::where('status', $status)
            ->whereIn('target_id', $groups->pluck('target_id'))
            ->get(['target_type', 'target_id', 'reason', 'comment'])
            ->groupBy(fn ($report) => "{$report->target_type}:{$report->target_id}");

        $targets = $groups->groupBy('target_type')->map(fn ($items, $type) => Report::TARGETS[$type]::query()
            ->when($type !== 'user', fn ($query) => $query->with('user:id,username'))
            ->findMany($items->pluck('target_id'))
            ->keyBy('id'));

        return $groups->through(function ($group) use ($reports, $targets) {
            $groupReports = $reports["{$group->target_type}:{$group->target_id}"];
            return [
                'target_type' => $group->target_type,
                'target_id' => $group->target_id,
                'reports_count' => $group->reports_count,
                'reasons' => $groupReports->countBy('reason'),
                'comments' => $groupReports->pluck('comment')->filter()->values(),
                'target' => $targets[$group->target_type]->get($group->target_id),
            ];
        });
    }

    public function resolveReports(Request $request, CloudinaryClient $cloudinary){
        $validated = $request->validate([
            'target_type' => ['required', Rule::in(array_keys(Report::TARGETS))],
            'target_id' => 'required|integer',
            'decision' => 'required|in:delete_content,ban_author,reject',
        ]);

        $reports = Report::with('reporter:id,username,email')
            ->where('status', 'new')
            ->where('target_type', $validated['target_type'])
            ->where('target_id', $validated['target_id'])
            ->get();
        abort_if($reports->isEmpty(), 409, 'Sūdzības jau ir izskatītas');

        $target = Report::TARGETS[$validated['target_type']]::find($validated['target_id']);
        $author = $target instanceof User ? $target : $target?->user;

        if ($validated['decision'] === 'ban_author') {
            abort_unless($author, 409, 'Saturs jau ir dzēsts, autoru nevar noteikt');
            if ($author->is($request->user())) {
                return response()->json(['message' => 'Nevar bloķēt savu kontu'], 403);
            }
        }

        DB::transaction(function () use ($validated, $reports, $target, $author, $cloudinary) {
            if ($validated['decision'] === 'delete_content' && $target) {
                $this->deleteReportedContent($validated['target_type'], $target, $cloudinary);
            }
            if ($validated['decision'] === 'ban_author') {
                $this->withLog('ban', 'user', $author->id, fn () => $this->ban($author));
            }
            Report::whereKey($reports->modelKeys())->update([
                'status' => $validated['decision'] === 'reject' ? 'rejected' : 'approved',
                'resolved_by' => auth()->id(),
                'resolved_at' => now(),
            ]);
            $reports->each(fn ($report) => $this->log('report_resolve', 'report', $report->id));
        });

        $reports->each(fn ($report) => SendEmail::dispatch(
            $report->reporter->email,
            $report->reporter->username,
            'GameSpace | Tava sūdzība ir izskatīta',
            view('emails.report-result', [
                'username' => $report->reporter->username,
                'targetType' => $report->target_type,
                'date' => $report->created_at->format('d.m.Y.'),
                'reason' => $report->reason,
                'decision' => $validated['decision'],
            ])->render(),
        ));
    }

    private function deleteReportedContent(string $type, $target, CloudinaryClient $cloudinary){
        if ($target instanceof User) {
            $this->withLog('content_delete', 'profile', $target->id, function () use ($target, $cloudinary) {
                if ($target->avatar_url) {
                    $cloudinary->deleteAvatar($target->id);
                }
                $target->forceFill(['bio' => null, 'avatar_url' => null])->save();
            });
            return;
        }
        $this->withLog('content_delete', $type, $target->id, fn () => $target->delete());
    }

    private function ban(User $user){
        $user->forceFill(['is_banned' => true])->save();
        $user->tokens()->delete();
    }

    private function withLog(string $action, string $targetType, int $targetId, callable $change){
        DB::transaction(function () use ($action, $targetType, $targetId, $change) {
            $change();
            $this->log($action, $targetType, $targetId);
        });
    }

    private function log(string $action, string $targetType, int $targetId){
        ModerationLog::create([
            'admin_id' => auth()->id(),
            'action_type' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
        ]);
    }

    private function perPage(Request $request){
        return $request->validate(['per_page' => 'sometimes|integer|min:1|max:100'])['per_page'] ?? 25;
    }
}
