<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value', 'group', 'type', 'label', 'description'];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\Settings::flush());
        static::deleted(fn () => \App\Support\Settings::flush());
    }

    public function scopeGroup($query, string $group)
    {
        return $query->where('group', $group);
    }
}
