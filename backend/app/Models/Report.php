<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    const UPDATED_AT = null;

    public const TARGETS = [
        'review' => Review::class,
        'discussion' => Discussion::class,
        'discussion_message' => DiscussionMessage::class,
        'user' => User::class,
        'list' => GameList::class,
    ];

    public const REASONS = ['spam', 'offensive', 'inappropriate_image', 'spoiler', 'other'];

    protected $fillable = ['reporter_id', 'target_type', 'target_id', 'reason', 'comment'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
