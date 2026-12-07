<?php

namespace App\Http\Controllers;

use App\Models\GameList;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'target_type' => ['required', Rule::in(array_keys(Report::TARGETS))],
            'target_id' => 'required|integer',
            'reason' => ['required', Rule::in(Report::REASONS)],
            'comment' => 'nullable|string|max:250',
        ]);

        $user = $request->user();
        $target = Report::TARGETS[$validated['target_type']]::findOrFail($validated['target_id']);

        abort_if($target instanceof GameList && !$target->is_public, 404);
        abort_if($target instanceof User ? $target->is($user) : $target->user()->is($user), 403);

        try {
            return Report::create([...$validated, 'reporter_id' => $user->id]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Tu jau esi iesniedzis sūdzību par šo saturu');
        }
    }
}
