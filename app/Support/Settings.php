<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Collection;

class Settings
{
    protected static ?Collection $cache = null;

    public static function all(): Collection
    {
        if (static::$cache === null) {
            try {
                static::$cache = SystemSetting::pluck('value', 'key');
            } catch (\Throwable) {
                static::$cache = collect();
            }
        }

        return static::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::all()->get($key, $default);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = static::get($key);

        return $value === null ? $default : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function set(string $key, mixed $value): void
    {
        SystemSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        static::flush();
    }

    public static function flush(): void
    {
        static::$cache = null;
    }

    public static function companyName(): string
    {
        return (string) static::get('company.name', config('app.name'));
    }

    public static function currency(): string
    {
        return (string) static::get('payroll.currency', 'USD');
    }

    public static function currencySymbol(?string $code = null): string
    {
        return match (strtoupper($code ?? static::currency())) {
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'INR' => '₹',
            'PKR' => '₨',
            'AED' => 'AED ',
            'SAR' => 'SAR ',
            'BDT' => '৳',
            'NGN' => '₦',
            'KES' => 'KSh ',
            default => strtoupper($code ?? static::currency()).' ',
        };
    }

    public static function money(float|int|string|null $amount, ?string $currency = null): string
    {
        return static::currencySymbol($currency).number_format((float) $amount, 2);
    }

    public static function dateFormat(): string
    {
        return (string) static::get('general.date_format', 'd M Y');
    }

    public static function timezone(): string
    {
        return (string) static::get('general.timezone', config('app.timezone', 'UTC'));
    }

    public static function workStart(): string
    {
        return (string) static::get('attendance.office_start', '09:00');
    }

    public static function workEnd(): string
    {
        return (string) static::get('attendance.office_end', '18:00');
    }

    public static function workingDays(): array
    {
        $value = (string) static::get('attendance.working_days', '1,2,3,4,5');

        return array_map('intval', array_filter(explode(',', $value), 'strlen'));
    }

    public static function isWorkingDay(\Carbon\CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, static::workingDays(), true);
    }
}
