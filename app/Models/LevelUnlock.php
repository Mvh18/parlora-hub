<?php

namespace App\Models;

use App\Enums\UnlockSource;
use Database\Factories\LevelUnlockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One level a learner may study. `level_unlocks` is the single source of
 * truth for level access: policies read it, the UI only reflects it.
 *
 * Nothing is fillable: only `App\Access\LevelAccess` writes rows, and no
 * request can grant access.
 *
 * @property int $id
 * @property int $user_id
 * @property int $level_id
 * @property UnlockSource $source
 * @property Carbon $created_at
 * @property-read User $user
 * @property-read Level $level
 */
class LevelUnlock extends Model
{
    /** @use HasFactory<LevelUnlockFactory> */
    use HasFactory;

    /** A row never changes. */
    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'source' => UnlockSource::class,
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Level, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }
}
