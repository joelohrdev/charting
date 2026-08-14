<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActivityAction;
use Carbon\CarbonImmutable;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * An append-only record of what a user did, so an instructor can review a
 * student's work — including entries the student has since voided.
 *
 * @property-read int $id
 * @property-read int $user_id
 * @property-read ActivityAction $action
 * @property-read string|null $subject_type
 * @property-read int|null $subject_id
 * @property-read array<string, mixed>|null $properties
 * @property-read string|null $ip_address
 * @property-read CarbonImmutable $created_at
 */
#[Fillable(['user_id', 'action', 'subject_type', 'subject_id', 'properties', 'ip_address'])]
final class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    /**
     * Recording is suspended while seeding, where entries are written with
     * back-dated timestamps and their log rows are generated separately.
     */
    private static bool $recording = true;

    /**
     * Write an entry for the given user. Silently does nothing while recording
     * is paused, so callers never need to know.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function record(
        User $user,
        ActivityAction $action,
        ?Model $subject = null,
        array $properties = [],
    ): ?self {
        if (! self::$recording) {
            return null;
        }

        return self::create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => request()->ip(),
        ]);
    }

    /**
     * Run a callback with recording suspended.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function withoutRecording(callable $callback): mixed
    {
        self::$recording = false;

        try {
            return $callback();
        } finally {
            self::$recording = true;
        }
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'properties' => 'array',
        ];
    }
}
