<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use Database\Factories\InvitationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

final class Invitation extends Model
{
    /** @use HasFactory<InvitationFactory> */
    use HasFactory, MassPrunable;

    /** @var array<int, string> */
    protected $fillable = [
        'email',
        'token',
        'role',
        'invited_by',
        'teacher_id',
        'expires_at',
        'accepted_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'email' => 'string',
        'token' => 'string',
        'role' => Role::class,
        'invited_by' => 'integer',
        'teacher_id' => 'integer',
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Invitations that expired without being accepted. Pruning them frees the
     * student ID to be invited again; accepted invitations are kept.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::whereNull('accepted_at')->where('expires_at', '<', now());
    }

    public static function generateToken(): string
    {
        return Str::random(64);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }
}
