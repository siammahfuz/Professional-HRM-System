@extends('layouts.app')

@section('title', $employee->full_name)
@section('page_title', 'Employee Profile')
@section('breadcrumb', 'People / Employees / Profile')

@section('content')
    @php
        $u = auth()->user();
        $statusColor = match ($employee->status) {
            'active' => 'success',
            'probation' => 'info',
            'on_leave' => 'warning',
            'resigned' => 'secondary',
            default => 'danger',
        };
    @endphp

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
                <span class="badge badge-soft-{{ $statusColor }}">{{ ucwords(str_replace('_', ' ', $employee->status)) }}</span>
            </div>
        </div>
        <div class="profile-actions">
            @if ($u->hasPermission('employees.update'))
                <a href="{{ route('employees.edit', $employee) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
            @endif
            @if ($u->hasPermission('payroll.view') && $employee->salaryStructure)
                <a href="{{ route('salaries.index', ['q' => $employee->employee_code]) }}" class="btn btn-light btn-sm"><i class="fa-solid fa-money-check-dollar"></i> Salary</a>
            @endif
            @if ($u->hasPermission('employees.update'))
                <form action="{{ route('employees.archive', $employee) }}" method="POST" data-confirm="Archive {{ $employee->full_name }}?">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-box-archive"></i> Archive</button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5>Contact & Personal</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-regular fa-envelope"></i><span><span class="label">Work email</span><span class="value">{{ $employee->email }}</span></span></div>
                        <div class="detail-item"><i class="fa-regular fa-envelope-open"></i><span><span class="label">Personal email</span><span class="value">{{ $employee->personal_email ?? '—' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-phone"></i><span><span class="label">Phone</span><span class="value">{{ $employee->phone }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-cake-candles"></i><span><span class="label">Date of birth</span><span class="value">{{ $employee->date_of_birth?->format('d M Y') }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-venus-mars"></i><span><span class="label">Gender · Marital status</span><span class="value">{{ ucfirst($employee->gender) }} · {{ ucfirst($employee->marital_status ?? '—') }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-droplet"></i><span><span class="label">Blood group</span><span class="value">{{ $employee->blood_group ?? '—' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-location-dot"></i><span><span class="label">Address</span><span class="value">{{ collect([$employee->address, $employee->city, $employee->state, $employee->postal_code, $employee->country])->filter()->join(', ') ?: '—' }}</span></span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5>Employment</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-solid fa-sitemap"></i><span><span class="label">Department</span><span class="value">{{ $employee->department?->name ?? '—' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-ranking-star"></i><span><span class="label">Designation</span><span class="value">{{ $employee->designation?->title ?? '—' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-user-tie"></i><span><span class="label">Reporting to</span><span class="value">{{ $employee->manager?->full_name ?? '—' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-briefcase"></i><span><span class="label">Employment type</span><span class="value">{{ ucwords(str_replace('_', ' ', $employee->employment_type)) }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-location-crosshairs"></i><span><span class="label">Work location</span><span class="value">{{ $employee->work_location ?? '—' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-calendar-day"></i><span><span class="label">Probation / confirmation</span><span class="value">{{ $employee->probation_end_date?->format('d M Y') ?? '—' }}</span></span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5>Emergency & Payroll</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-solid fa-person-circle-exclamation"></i><span><span class="label">Emergency contact</span><span class="value">{{ $employee->emergency_contact_name ?? '—' }} {{ $employee->emergency_contact_relation ? '('.$employee->emergency_contact_relation.')' : '' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-phone-volume"></i><span><span class="label">Emergency phone</span><span class="value">{{ $employee->emergency_contact_phone ?? '—' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-building-columns"></i><span><span class="label">Bank</span><span class="value">{{ $employee->bank_name ?? '—' }} {{ $employee->bank_account_number ? '· '.$employee->bank_account_number : '' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-money-check-dollar"></i><span><span class="label">Gross salary</span><span class="value">{{ $employee->salaryStructure ? \App\Support\Settings::money($employee->salaryStructure->gross_salary) : 'Not configured' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-shield-halved"></i><span><span class="label">Tax ID</span><span class="value">{{ $employee->tax_id ?? '—' }}</span></span></div>
                        <div class="detail-item"><i class="fa-solid fa-users"></i><span><span class="label">Direct reports</span><span class="value">{{ $employee->subordinates->count() }} team member(s)</span></span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header pb-0 border-0">
            <ul class="nav nav-tabs w-100" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-overview" type="button">Overview</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-attendance" type="button">Attendance</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-leave" type="button">Leave</button></li>
                @if ($u->hasPermission('payroll.view'))
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-payroll" type="button">Payroll</button></li>
                @endif
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-documents" type="button">Documents</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-history" type="button">Education & Experience</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-performance" type="button">Performance</button></li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-overview">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <h6 class="mb-2">Personal Details</h6>
                            <p class="mb-1"><strong>Employee ID:</strong> {{ $employee->employee_code }}</p>
                            <p class="mb-1"><strong>Nationality:</strong> {{ $employee->nationality ?? '—' }}</p>
                            <p class="mb-1"><strong>Date of birth:</strong> {{ $employee->date_of_birth?->format('d M Y') }}</p>
                            <p class="mb-1"><strong>Marital status:</strong> {{ ucfirst($employee->marital_status ?? '—') }}</p>
                            <p class="mb-0"><strong>Joined:</strong> {{ $employee->joining_date?->format('d M Y') }} ({{ $employee->tenureLabel() }})</p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-2">Notes</h6>
                            <p class="mb-0" style="color:var(--hr-muted)">{{ $employee->notes ?: 'No internal notes recorded for this employee.' }}</p>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-attendance">
                    <div class="table-wrap">
                        <table class="table table-app">
                            <thead><tr><th>Date</th><th>Status</th><th>Check In</th><th>Check Out</th><th>Worked</th><th>Late</th><th>Overtime</th></tr></thead>
                            <tbody>
                                @forelse ($attendance as $record)
                                    <tr>
                                        <td>{{ $record->date->format('d M Y') }}</td>
                                        <td><span class="badge badge-soft-{{ $record->status === 'present' ? 'success' : ($record->status === 'absent' ? 'danger' : ($record->status === 'on_leave' ? 'info' : 'warning')) }}">{{ $record->status_label }}</span></td>
                                        <td>{{ $record->check_in_formatted }}</td>
                                        <td>{{ $record->check_out_formatted }}</td>
                                        <td>{{ $record->worked_hours }}</td>
                                        <td>{{ $record->late_minutes ? $record->late_minutes.' min' : '—' }}</td>
                                        <td>{{ $record->overtime_minutes ? $record->overtime_minutes.' min' : '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="table-empty">No attendance records.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-leave">
                    <div class="table-wrap">
                        <table class="table table-app">
                            <thead><tr><th>Application</th><th>Type</th><th>Dates</th><th>Days</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse ($leaves as $leave)
                                    <tr>
                                        <td><a href="{{ route('leaves.show', $leave) }}" class="cell-title text-decoration-none">{{ $leave->application_no }}</a></td>
                                        <td>{{ $leave->leaveType?->name }}</td>
                                        <td>{{ $leave->start_date->format('d M') }} – {{ $leave->end_date->format('d M Y') }}</td>
                                        <td>{{ rtrim(rtrim(number_format($leave->total_days, 1), '0'), '.') }}</td>
                                        <td><span class="badge badge-soft-{{ $leave->statusColor() }}">{{ $leave->status_label }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="table-empty">No leave applications.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($u->hasPermission('payroll.view'))
                    <div class="tab-pane fade" id="tab-payroll">
                        <div class="table-wrap">
                            <table class="table table-app">
                                <thead><tr><th>Payroll No</th><th>Period</th><th>Gross</th><th>Deductions</th><th>Net</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                    @forelse ($recentPayroll as $payroll)
                                        <tr>
                                            <td>{{ $payroll->payroll_no }}</td>
                                            <td>{{ $payroll->periodLabel() }}</td>
                                            <td>{{ \App\Support\Settings::money($payroll->gross_salary) }}</td>
                                            <td>{{ \App\Support\Settings::money($payroll->total_deductions) }}</td>
                                            <td class="fw-semibold">{{ \App\Support\Settings::money($payroll->net_salary) }}</td>
                                            <td><span class="badge badge-soft-{{ $payroll->statusColor() }}">{{ ucfirst($payroll->status) }}</span></td>
                                            <td class="text-end"><a href="{{ route('payroll.show', $payroll) }}" class="btn btn-icon btn-sm"><i class="fa-regular fa-eye"></i></a></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="table-empty">No payroll records.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <div class="tab-pane fade" id="tab-documents">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">Employee Documents</h6>
                        @if ($u->hasPermission('employees.documents'))
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addDocumentModal"><i class="fa-solid fa-upload"></i> Upload document</button>
                        @endif
                    </div>
                    <div class="row g-3">
                        @forelse ($employee->documents as $document)
                            <div class="col-md-6 col-xl-4">
                                <div class="border rounded-3 p-3 d-flex gap-3 align-items-center h-100">
                                    <span class="stat-icon" style="--stat-color:#2563eb;width:42px;height:42px;font-size:.9rem"><i class="fa-regular fa-file-lines"></i></span>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="cell-title text-truncate">{{ $document->title }}</div>
                                        <div class="cell-sub">{{ ucfirst($document->document_type) }} · {{ number_format(($document->file_size ?? 0) / 1024, 0) }} KB</div>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('employees.documents.download', [$employee, $document]) }}" class="btn btn-icon btn-sm" title="Download"><i class="fa-solid fa-download"></i></a>
                                        @if ($u->hasPermission('employees.documents'))
                                            <form action="{{ route('employees.documents.destroy', [$employee, $document]) }}" method="POST" data-confirm="Delete this document?">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-icon btn-sm text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12"><div class="table-empty"><i class="fa-regular fa-folder-open"></i>No documents uploaded yet.</div></div>
                        @endforelse
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-history">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">Education</h6>
                                @if ($u->hasPermission('employees.update'))
                                    <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addEducationModal"><i class="fa-solid fa-plus"></i> Add</button>
                                @endif
                            </div>
                            <div class="timeline">
                                @forelse ($employee->education as $education)
                                    <div class="timeline-item">
                                        <div class="timeline-date">{{ $education->start_year }} – {{ $education->end_year ?? 'Present' }}</div>
                                        <div class="timeline-title">{{ $education->degree }}</div>
                                        <div class="timeline-desc">{{ $education->institution }}{{ $education->field_of_study ? ' · '.$education->field_of_study : '' }}{{ $education->grade ? ' · '.$education->grade : '' }}</div>
                                        @if ($u->hasPermission('employees.update'))
                                            <form action="{{ route('employees.education.destroy', [$employee, $education]) }}" method="POST" data-confirm="Remove this education record?">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-link btn-sm p-0 text-danger" style="font-size:.72rem">Remove</button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <div class="table-empty"><i class="fa-solid fa-graduation-cap"></i>No education records.</div>
                                @endforelse
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">Work Experience</h6>
                                @if ($u->hasPermission('employees.update'))
                                    <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addExperienceModal"><i class="fa-solid fa-plus"></i> Add</button>
                                @endif
                            </div>
                            <div class="timeline">
                                @forelse ($employee->experiences as $experience)
                                    <div class="timeline-item">
                                        <div class="timeline-date">{{ $experience->start_date?->format('M Y') }} – {{ $experience->end_date?->format('M Y') ?? 'Present' }}</div>
                                        <div class="timeline-title">{{ $experience->designation }}</div>
                                        <div class="timeline-desc">{{ $experience->company }}{{ $experience->description ? ' · '.$experience->description : '' }}</div>
                                        @if ($u->hasPermission('employees.update'))
                                            <form action="{{ route('employees.experience.destroy', [$employee, $experience]) }}" method="POST" data-confirm="Remove this experience record?">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-link btn-sm p-0 text-danger" style="font-size:.72rem">Remove</button>
                                            </form>
                                        @endif
                                    </div>
                                @empty
                                    <div class="table-empty"><i class="fa-solid fa-briefcase"></i>No work experience records.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="tab-performance">
                    <div class="table-wrap">
                        <table class="table table-app">
                            <thead><tr><th>Review</th><th>Period</th><th>Rating</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @forelse ($reviews as $review)
                                    <tr>
                                        <td>{{ $review->review_no }}</td>
                                        <td>{{ $review->period }}</td>
                                        <td><span class="fw-semibold">{{ $review->overall_rating ?? '—' }}</span> / 5</td>
                                        <td><span class="badge badge-soft-{{ $review->statusColor() }}">{{ ucwords(str_replace('_', ' ', $review->status)) }}</span></td>
                                        <td class="text-end"><a href="{{ route('performance.reviews.show', $review) }}" class="btn btn-icon btn-sm"><i class="fa-regular fa-eye"></i></a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="table-empty">No performance reviews.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @if ($u->hasPermission('employees.documents'))
        <div class="modal fade" id="addDocumentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('employees.documents.store', $employee) }}" method="POST" enctype="multipart/form-data" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Upload Document</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label required">Title</label><input type="text" name="title" class="form-control" required></div>
                        <div class="mb-3">
                            <label class="form-label required">Type</label>
                            <select name="document_type" class="form-select" required>
                                @foreach (['contract', 'id', 'certificate', 'education', 'medical', 'other'] as $type)
                                    <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3"><label class="form-label required">File</label><input type="file" name="file" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"></div>
                        <div class="mb-0"><label class="form-label">Expiry date</label><input type="date" name="expires_at" class="form-control"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Upload</button></div>
                </form>
            </div>
        </div>
    @endif

    @if ($u->hasPermission('employees.update'))
        <div class="modal fade" id="addEducationModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('employees.education.store', $employee) }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Add Education</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label required">Degree</label><input type="text" name="degree" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label required">Institution</label><input type="text" name="institution" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Field of study</label><input type="text" name="field_of_study" class="form-control"></div>
                        <div class="row g-3 mb-3">
                            <div class="col-6"><label class="form-label">Start year</label><input type="number" name="start_year" class="form-control" min="1950" max="2100"></div>
                            <div class="col-6"><label class="form-label">End year</label><input type="number" name="end_year" class="form-control" min="1950" max="2100"></div>
                        </div>
                        <div class="mb-0"><label class="form-label">Grade</label><input type="text" name="grade" class="form-control"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="addExperienceModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form action="{{ route('employees.experience.store', $employee) }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Add Work Experience</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label required">Company</label><input type="text" name="company" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label required">Designation</label><input type="text" name="designation" class="form-control" required></div>
                        <div class="row g-3 mb-3">
                            <div class="col-6"><label class="form-label required">Start date</label><input type="date" name="start_date" class="form-control" required></div>
                            <div class="col-6"><label class="form-label">End date</label><input type="date" name="end_date" class="form-control"></div>
                        </div>
                        <div class="mb-0"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control"></textarea></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
                </form>
            </div>
        </div>
    @endif
@endpush
