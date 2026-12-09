@extends('layouts.app')

@section('title', $announcement->title)
@section('page_title', 'Announcement')
@section('breadcrumb', 'Workplace / Announcements / Details')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Announcement</h2>
            <p>Published {{ $announcement->published_at?->format('l, d F Y \a\t h:i A') ?? 'as a draft' }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('announcements.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left"></i> Back</a>
            @if ($u->hasPermission('announcements.manage'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editAnnouncement"><i class="fa-solid fa-pen"></i> Edit</button>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge badge-soft-{{ $announcement->categoryColor() }}">{{ ucfirst($announcement->category) }}</span>
                        @if ($announcement->is_pinned)
                            <span class="badge badge-soft-primary"><i class="fa-solid fa-thumbtack me-1"></i>Pinned</span>
                        @endif
                        <span class="badge badge-soft-secondary"><i class="fa-solid fa-users me-1"></i>{{ $announcement->audience === 'all' ? 'Everyone' : ($announcement->department?->name ?? 'Department') }}</span>
                    </div>
                    <h2 style="font-size:1.5rem">{{ $announcement->title }}</h2>
                    <div class="d-flex align-items-center gap-2 my-3 pb-3" style="border-bottom:1px solid var(--hr-border)">
                        <span class="avatar avatar-sm avatar-initials">{{ str($announcement->creator?->name ?? 'HR')->substr(0, 2)->upper() }}</span>
                        <div style="font-size:.78rem">
                            <strong>{{ $announcement->creator?->name ?? 'System' }}</strong>
                            <span style="color:var(--hr-muted)"> &middot; {{ $announcement->published_at?->diffForHumans() }}</span>
                        </div>
                    </div>
                    <div style="font-size:.9rem;line-height:1.75;color:var(--hr-ink)">
                        {!! nl2br(e($announcement->content)) !!}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h5>Details</h5></div>
                <div class="card-body">
                    <div class="detail-list">
                        <div class="detail-item"><i class="fa-solid fa-tag"></i><div><div class="label">Category</div><div class="value">{{ ucfirst($announcement->category) }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-users"></i><div><div class="label">Audience</div><div class="value">{{ $announcement->audience === 'all' ? 'All employees' : ($announcement->department?->name ?? 'Department') }}</div></div></div>
                        <div class="detail-item"><i class="fa-regular fa-calendar"></i><div><div class="label">Published</div><div class="value">{{ $announcement->published_at?->format('d M Y, h:i A') ?? 'Draft' }}</div></div></div>
                        <div class="detail-item"><i class="fa-regular fa-calendar-xmark"></i><div><div class="label">Expires</div><div class="value">{{ $announcement->expires_at?->format('d M Y, h:i A') ?? 'No expiry' }}</div></div></div>
                        <div class="detail-item"><i class="fa-solid fa-clock-rotate-left"></i><div><div class="label">Last updated</div><div class="value">{{ $announcement->updated_at->format('d M Y, h:i A') }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('announcements.manage'))
        <div class="modal fade" id="editAnnouncement" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form action="{{ route('announcements.update', $announcement) }}" method="POST" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit Announcement</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label required">Title</label><input type="text" name="title" value="{{ $announcement->title }}" class="form-control" maxlength="150" required></div>
                            <div class="col-md-4">
                                <label class="form-label required">Category</label>
                                <select name="category" class="form-select" required>
                                    @foreach (['general' => 'General', 'policy' => 'Policy', 'event' => 'Event', 'holiday' => 'Holiday', 'urgent' => 'Urgent'] as $value => $label)
                                        <option value="{{ $value }}" @selected($announcement->category === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">Audience</label>
                                <select name="audience" class="form-select" required>
                                    <option value="all" @selected($announcement->audience === 'all')>Everyone</option>
                                    <option value="department" @selected($announcement->audience === 'department')>Specific department</option>
                                </select>
                            </div>
                            <div class="col-md-4"><label class="form-label">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">Select department</option>
                                    @foreach (\App\Models\Department::orderBy('name')->get() as $department)
                                        <option value="{{ $department->id }}" @selected($announcement->department_id === $department->id)>{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12"><label class="form-label required">Content</label><textarea name="content" rows="6" class="form-control" required>{{ $announcement->content }}</textarea></div>
                            <div class="col-md-4"><label class="form-label">Publish date</label><input type="datetime-local" name="published_at" value="{{ $announcement->published_at?->format('Y-m-d\TH:i') }}" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label">Expires</label><input type="datetime-local" name="expires_at" value="{{ $announcement->expires_at?->format('Y-m-d\TH:i') }}" class="form-control"></div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_pinned" value="1" id="editPinned" @checked($announcement->is_pinned)>
                                    <label class="form-check-label" for="editPinned">Pin to top</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                </form>
            </div>
        </div>
    @endif
@endpush
