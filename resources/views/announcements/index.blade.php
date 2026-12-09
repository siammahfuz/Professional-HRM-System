@extends('layouts.app')

@section('title', 'Announcements')
@section('page_title', 'Announcements')
@section('breadcrumb', 'Workplace / Announcements')

@section('content')
    @php $u = auth()->user(); @endphp

    <div class="page-head">
        <div>
            <h2>Company Announcements</h2>
            <p>Stay informed about policies, events, holidays and important updates from the HR team.</p>
        </div>
        <div class="page-actions">
            @if ($u->hasPermission('announcements.manage'))
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAnnouncement">
                    <i class="fa-solid fa-bullhorn"></i> New announcement
                </button>
            @endif
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <form action="{{ route('announcements.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end w-100">
                <div class="search-field">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search announcements…">
                </div>
                <select name="category" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                    <option value="">All categories</option>
                    @foreach (['general' => 'General', 'policy' => 'Policy', 'event' => 'Event', 'holiday' => 'Holiday', 'urgent' => 'Urgent'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($u->hasPermission('announcements.manage'))
                    <label class="form-check form-switch mb-1 ms-2">
                        <input class="form-check-input" type="checkbox" name="all" value="1" onchange="this.form.submit()" @checked(request()->boolean('all'))>
                        <span class="form-check-label" style="font-size:.78rem">Include drafts & expired</span>
                    </label>
                @endif
                <button class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                @if (request()->hasAny(['q', 'category', 'all']))
                    <a href="{{ route('announcements.index') }}" class="btn btn-light btn-sm">Reset</a>
                @endif
            </form>
        </div>
    </div>

    <div class="row g-3">
        @forelse ($announcements as $announcement)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    @if ($announcement->is_pinned)
                        <div class="position-absolute top-0 end-0 m-3">
                            <span class="badge badge-soft-primary"><i class="fa-solid fa-thumbtack me-1"></i>Pinned</span>
                        </div>
                    @endif
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge badge-soft-{{ $announcement->categoryColor() }}">{{ ucfirst($announcement->category) }}</span>
                            @if ($announcement->audience === 'department')
                                <span class="badge badge-soft-secondary">{{ $announcement->department?->name ?? 'Department' }}</span>
                            @endif
                        </div>
                        <h5 class="mb-2 pe-4">{{ $announcement->title }}</h5>
                        <p class="flex-grow-1 mb-3" style="font-size:.82rem;color:var(--hr-muted)">
                            {{ \Illuminate\Support\Str::limit(strip_tags($announcement->content), 130) }}
                        </p>
                        <div class="d-flex align-items-center justify-content-between pt-3" style="border-top:1px solid var(--hr-border)">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm avatar-initials">{{ str($announcement->creator?->name ?? 'HR')->substr(0, 2)->upper() }}</span>
                                <span style="font-size:.72rem;color:var(--hr-muted)">
                                    {{ $announcement->creator?->name ?? 'System' }}<br>
                                    {{ $announcement->published_at?->format('d M Y') ?? 'Draft' }}
                                </span>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="{{ route('announcements.show', $announcement) }}" class="btn btn-sm btn-light"><i class="fa-regular fa-eye"></i></a>
                                @if ($u->hasPermission('announcements.manage'))
                                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#editAnnouncement{{ $announcement->id }}"><i class="fa-solid fa-pen"></i></button>
                                    <form action="{{ route('announcements.destroy', $announcement) }}" method="POST" data-confirm="Delete this announcement?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light text-danger"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card"><div class="table-empty"><i class="fa-solid fa-bullhorn"></i>No announcements found.@if ($u->hasPermission('announcements.manage')) Publish your first announcement to keep the team informed.@endif</div></div>
            </div>
        @endforelse
    </div>

    @if ($announcements->hasPages())
        <div class="mt-3">{{ $announcements->links() }}</div>
    @endif
@endsection

@push('modals')
    @if (auth()->user()->hasPermission('announcements.manage'))
        <div class="modal fade" id="createAnnouncement" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form action="{{ route('announcements.store') }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">New Announcement</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label required">Title</label><input type="text" name="title" class="form-control" maxlength="150" required></div>
                            <div class="col-md-4">
                                <label class="form-label required">Category</label>
                                <select name="category" class="form-select" required>
                                    @foreach (['general' => 'General', 'policy' => 'Policy', 'event' => 'Event', 'holiday' => 'Holiday', 'urgent' => 'Urgent'] as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label required">Audience</label>
                                <select name="audience" class="form-select" id="createAudience" required>
                                    <option value="all">Everyone</option>
                                    <option value="department">Specific department</option>
                                </select>
                            </div>
                            <div class="col-md-4" id="createDepartmentWrap" style="display:none">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select">
                                    <option value="">Select department</option>
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12"><label class="form-label required">Content</label><textarea name="content" rows="6" class="form-control" maxlength="10000" required></textarea></div>
                            <div class="col-md-4"><label class="form-label">Publish date</label><input type="datetime-local" name="published_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="form-control"></div>
                            <div class="col-md-4"><label class="form-label">Expires</label><input type="datetime-local" name="expires_at" class="form-control"></div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_pinned" value="1" id="createPinned">
                                    <label class="form-check-label" for="createPinned">Pin to top</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Publish</button></div>
                </form>
            </div>
        </div>

        @foreach ($announcements as $announcement)
            <div class="modal fade" id="editAnnouncement{{ $announcement->id }}" tabindex="-1" aria-hidden="true">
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
                                <div class="col-md-4">
                                    <label class="form-label">Department</label>
                                    <select name="department_id" class="form-select">
                                        <option value="">Select department</option>
                                        @foreach ($departments as $department)
                                            <option value="{{ $department->id }}" @selected($announcement->department_id === $department->id)>{{ $department->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12"><label class="form-label required">Content</label><textarea name="content" rows="6" class="form-control" maxlength="10000" required>{{ $announcement->content }}</textarea></div>
                                <div class="col-md-4"><label class="form-label">Publish date</label><input type="datetime-local" name="published_at" value="{{ $announcement->published_at?->format('Y-m-d\TH:i') }}" class="form-control"></div>
                                <div class="col-md-4"><label class="form-label">Expires</label><input type="datetime-local" name="expires_at" value="{{ $announcement->expires_at?->format('Y-m-d\TH:i') }}" class="form-control"></div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" name="is_pinned" value="1" id="pinned{{ $announcement->id }}" @checked($announcement->is_pinned)>
                                        <label class="form-check-label" for="pinned{{ $announcement->id }}">Pin to top</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save changes</button></div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
@endpush

@push('scripts')
    <script>
        const audience = document.getElementById('createAudience');
        const deptWrap = document.getElementById('createDepartmentWrap');
        audience?.addEventListener('change', function () {
            deptWrap.style.display = this.value === 'department' ? '' : 'none';
        });
    </script>
@endpush
