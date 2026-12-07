<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    public const UPDATED_AT = null; // log rows are never edited

    protected $fillable = ['user_id', 'action', 'event_id', 'target_user_id', 'description', 'details'];

    protected $casts = ['details' => 'array'];

    // Readable names for the filter dropdown on the Activity log page
    public const ACTIONS = [
        'checkin.manual' => 'Manual check-in',
        'checkin.removed' => 'Check-in removed',
        'excuse.submitted' => 'Excuse submitted',
        'excuse.approved' => 'Excuse approved',
        'excuse.rejected' => 'Excuse rejected',
        'event.archived' => 'Event archived',
        'event.restored' => 'Event restored',
        'staff.added' => 'Gate staff added',
        'staff.removed' => 'Gate staff removed',
        'user.updated' => 'User updated',
        'masterlist.imported' => 'Masterlist imported',
        'checkin.rejected' => 'ID check failed',
        'photo.updated' => 'Photo changed',
    ];

    /**
     * Save one log entry. The person doing it is the logged-in user.
     * Example: ActivityLog::record('checkin.removed', 'Removed the check-in of Juan', $event, $student, ['reason' => '...']);
     */
    public static function record(string $action, string $description, ?Event $event = null, ?User $target = null, array $details = []): self
    {
        return static::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'event_id' => $event?->id,
            'target_user_id' => $target?->id,
            'description' => $description,
            'details' => $details ?: null,
        ]);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class)->withTrashed();
    }

    public function targetUser()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
