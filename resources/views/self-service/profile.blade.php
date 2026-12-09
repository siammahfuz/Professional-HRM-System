@extends('layouts.app')

@section('title', 'My Profile')
@section('page_title', 'My Profile')
@section('breadcrumb', 'Workspace / My Profile')

@section('content')
    <div class="profile-hero mb-4">
        <img src="{{ $employee->photoUrl() }}" class="avatar avatar-xl" alt="{{ $employee->full_name }}">
        <div class="flex-grow-1">
            <h2>{{ $employee->full_name }}</h2>
            <div class="meta">{{ $employee->designation?->title ?? 'No designation' }} · {{ $employee->department?->name ?? 'No department' }}</div>
            <div class="chips">
                <span class="chip"><i class="fa-solid fa-id-badge"></i> {{ $employee->employee_code }}</span>
                <span class="chip"><i class="fa-regular fa-envelope"></i> {{ $employee->email }}</span>
                <span class="chip"><i class="fa-solid fa-calendar-check"></i> Joined {{ $employee->joining_date?->format('d M Y') }}</span>
                <span class="chip"><i class="fa-solid fa-clock"></i> {{ $employee->tenureLabel() }} tenure</span>
            </div>
        </div>
        <div class="profile-actions">
            <a href="{{ route('me.dashboard') }}" class="btn btn-light btn-sm"><i class="fa-solid fa-arrow-left"></i> Workspace</a>
            <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-sm"><i class="fa-solid fa-user-pen"></i> Account settings</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5>Contact & Personal</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-regular fa-envelope"></i><div><div class="label">Work email</div><div class="value">{{ $employee->email }}</div></div></div>
                        <div class="detail-item"><i class="fa-regular fa-envelope-open"></i><div><div class="label">Personal email</div><div class="value">{{ $employee->personal_email ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-phone"></i><div><div class="label">Phone</div><div class="value">{{ $employee->phone }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-cake-candles"></i><div><div class="label">Date of birth</div><div class="value">{{ $employee->date_of_birth?->format('d M Y') ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-venus-mars"></i><div><div class="label">Gender · Marital status</div><div class="value">{{ ucfirst($employee->gender ?? '—') }} · {{ ucfirst($employee->marital_status ?? '—') }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-droplet"></i><div><div class="label">Blood group</div><div class="value">{{ $employee->blood_group ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-location-dot"></i><div><div class="label">Address</div><div class="value">{{ collect([$employee->address, $employee->city, $employee->state, $employee->postal_code, $employee->country])->filter()->join(', ') ?: '—' }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5>Employment</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-solid fa-sitemap"></i><div><div class="label">Department</div><div class="value">{{ $employee->department?->name ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-ranking-star"></i><div><div class="label">Designation</div><div class="value">{{ $employee->designation?->title ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-user-tie"></i><div><div class="label">Reporting to</div><div class="value">{{ $employee->manager?->full_name ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-briefcase"></i><div><div class="label">Employment type</div><div class="value">{{ ucwords(str_replace('_', ' ', $employee->employment_type)) }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-location-crosshairs"></i><div><div class="label">Work location</div><div class="value">{{ $employee->work_location ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-shield-halved"></i><div><div class="label">Account role</div><div class="value">{{ $employee->user?->role?->name ?? '—' }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5>Emergency & Payroll</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-solid fa-person-circle-exclamation"></i><div><div class="label">Emergency contact</div><div class="value">{{ $employee->emergency_contact_name ?? '—' }} {{ $employee->emergency_contact_relation ? '('.$employee->emergency_contact_relation.')' : '' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-phone-volume"></i><div><div class="label">Emergency phone</div><div class="value">{{ $employee->emergency_contact_phone ?? '—' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-building-columns"></i><div><div class="label">Bank</div><div class="value">{{ $employee->bank_name ?? '—' }} {{ $employee->bank_account_number ? '· '.$employee->bank_account_number : '' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-money-check-dollar"></i><div><div class="label">Gross salary</div><div class="value">{{ $employee->salaryStructure ? \App\Support\Settings::money($employee->salaryStructure->gross_salary) : 'Confidential' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-shield-halved"></i><div><div class="label">Tax ID</div><div class="value">{{ $employee->tax_id ?? '—' }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header pb-0 border-0">
            <ul class="nav nav-tabs w-100" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-documents" type="button">Documents</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-education" type="button">Education</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-experience" type="button">Experience</button></li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-documents">
                    <div class="table-wrap">
                        <table class="table table-app">
                            <thead><tr><th>Document</th><th>Type</th><th>Uploaded</th><th>Expires</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                @forelse ($employee->documents as $document)
                                    <tr>
                                        <td><span class="cell-title d-block">{{ $document->title }}</span><span class="cell-sub">{{ $document->file_name }}</span></td>
                                        <td>{{ ucwords(str_replace('_', ' ', $document->document_type ?? '—')) }}</td>
                                        <td>{{ $document->created_at?->format('d M Y') }}</td>
                                        <td>{{ $document->expires_at?->format('d M Y') ?? '—' }}</td>
                                        <td class="text-end">
                                            @if (auth()->user()->hasPermission('employees.documents'))
                                                <a href="{{ route('employees.documents.download', [$employee, $document]) }}" class="btn btn-icon btn-sm" title="Download"><i class="fa-solid fa-download"></i></a>
                                            @else
                                                <span class="cell-sub">HR only</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="table-empty"><i class="fa-regular fa-folder-open"></i>No documents on file. Contact HR to upload your documents.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab-education">
                    <div class="table-wrap">
                        <table class="table table-app">
                            <thead><tr><th>Degree</th><th>Institution</th><th>Field</th><th>Years</th><th>Grade</th></tr></thead>
                            <tbody>
                                @forelse ($employee->education as $education)
                                    <tr>
                                        <td><span class="cell-title">{{ $education->degree }}</span></td>
                                        <td>{{ $education->institution }}</td>
                                        <td>{{ $education->field_of_study ?? '—' }}</td>
                                        <td>{{ $education->start_year ?? '—' }} – {{ $education->end_year ?? '—' }}</td>
                                        <td>{{ $education->grade ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="table-empty"><i class="fa-solid fa-graduation-cap"></i>No education records added.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab-experience">
                    <div class="table-wrap">
                        <table class="table table-app">
                            <thead><tr><th>Company</th><th>Designation</th><th>Period</th><th>Description</th></tr></thead>
                            <tbody>
                                @forelse ($employee->experiences as $experience)
                                    <tr>
                                        <td><span class="cell-title">{{ $experience->company }}</span></td>
                                        <td>{{ $experience->designation }}</td>
                                        <td>{{ $experience->start_date?->format('M Y') ?? '—' }} – {{ $experience->end_date?->format('M Y') ?? 'Present' }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($experience->description, 80) ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="table-empty"><i class="fa-solid fa-briefcase"></i>No prior experience records added.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
