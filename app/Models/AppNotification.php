<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $fillable = [
        'user_id', 'title', 'message', 'type', 'icon', 'action_url', 'is_read', 'read_at',
    ];

    protected function casts(): array
    {
        return ['is_read' => 'boolean', 'read_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function markRead(): void
    {
        if (! $this->is_read) {
            $this->update(['is_read' => true, 'read_at' => now()]);
        }
    }

    public static function send(User|int $user, string $title, string $message, string $type = 'info', ?string $url = null, string $icon = 'bell'): self
    {
        return static::create([
            'user_id' => $user instanceof User ? $user->id : $user,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'icon' => $icon,
            'action_url' => $url,
        ]);
    }

    public function typeColor(): string
    {
        return match ($this->type) {
            'success' => 'success',
            'warning' => 'warning',
            'danger' => 'danger',
            default => 'primary',
        };
    }
}
