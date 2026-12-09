@extends('layouts.app')

@section('title', 'System Settings')
@section('page_title', 'System Settings')
@section('breadcrumb', 'Administration / Settings')

@section('content')
    @php
        $selectOptions = [
            'general.timezone' => ['UTC' => 'UTC', 'Asia/Dubai' => 'Asia/Dubai', 'Asia/Karachi' => 'Asia/Karachi', 'Asia/Kolkata' => 'Asia/Kolkata', 'Europe/London' => 'Europe/London', 'America/New_York' => 'America/New_York', 'America/Los_Angeles' => 'America/Los_Angeles'],
            'general.date_format' => ['d M Y' => '22 Jan 2026', 'd/m/Y' => '22/01/2026', 'm/d/Y' => '01/22/2026', 'Y-m-d' => '2026-01-22'],
            'general.locale' => ['en' => 'English', 'ar' => 'العربية', 'ur' => 'اردو', 'fr' => 'Français'],
            'payroll.currency' => ['USD' => 'USD — US Dollar', 'EUR' => 'EUR — Euro', 'GBP' => 'GBP — British Pound', 'AED' => 'AED — UAE Dirham', 'PKR' => 'PKR — Pakistani Rupee', 'INR' => 'INR — Indian Rupee'],
            'mail.encryption' => ['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'None'],
        ];
    @endphp

    <div class="page-head">
        <div>
            <h2>Configuration</h2>
            <p>Company profile, attendance rules, payroll defaults, email and notification preferences.</p>
        </div>
    </div>

    <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header">
                <ul class="nav nav-pills gap-1 flex-wrap" role="tablist">
                    @foreach ($groups as $group => $settings)
                        <li class="nav-item">
                            <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#tab-{{ $group }}" style="font-size:.78rem;padding:.4rem .8rem;border-radius:8px">
                                {{ $groupLabels[$group] ?? ucfirst($group) }}
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    @foreach ($groups as $group => $settings)
                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-{{ $group }}">
                            <div class="row g-3">
                                @foreach ($settings as $setting)
                                    <div class="{{ in_array($setting->type, ['textarea']) ? 'col-12' : 'col-md-6' }}">
                                        @if ($setting->type === 'boolean')
                                            <label class="form-label d-block">{{ $setting->label }}</label>
                                            <input type="hidden" name="{{ $setting->key }}" value="0">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="{{ $setting->key }}" value="1" id="set-{{ str_replace('.', '-', $setting->key) }}" @checked($setting->value === '1')>
                                                <label class="form-check-label" for="set-{{ str_replace('.', '-', $setting->key) }}">Enabled</label>
                                            </div>
                                        @elseif ($setting->type === 'file')
                                            <label class="form-label">{{ $setting->label }}</label>
                                            <input type="file" name="{{ $setting->key }}" class="form-control" accept="image/*">
                                            @if ($setting->value)
                                                <div class="d-flex align-items-center gap-2 mt-2">
                                                    <img src="{{ asset('storage/'.$setting->value) }}" alt="Logo" style="height:36px;border-radius:6px">
                                                    <span class="cell-sub">Current logo</span>
                                                </div>
                                            @endif
                                        @elseif ($setting->type === 'select')
                                            <label class="form-label">{{ $setting->label }}</label>
                                            <select name="{{ $setting->key }}" class="form-select">
                                                @foreach ($selectOptions[$setting->key] ?? [$setting->value => $setting->value] as $value => $label)
                                                    <option value="{{ $value }}" @selected($setting->value === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($setting->type === 'textarea')
                                            <label class="form-label">{{ $setting->label }}</label>
                                            <textarea name="{{ $setting->key }}" rows="2" class="form-control">{{ $setting->value }}</textarea>
                                        @elseif ($setting->type === 'password')
                                            <label class="form-label">{{ $setting->label }}</label>
                                            <input type="password" name="{{ $setting->key }}" class="form-control" autocomplete="new-password" placeholder="Leave blank to keep current">
                                        @else
                                            <label class="form-label">{{ $setting->label }}</label>
                                            <input type="{{ $setting->type === 'number' ? 'number' : ($setting->type === 'time' ? 'time' : 'text') }}" name="{{ $setting->key }}" value="{{ $setting->value }}" class="form-control">
                                        @endif
                                        @if ($setting->description)
                                            <div class="form-text">{{ $setting->description }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('settings.index') }}" class="btn btn-light">Discard changes</a>
                <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save settings</button>
            </div>
        </div>
    </form>
@endsection
