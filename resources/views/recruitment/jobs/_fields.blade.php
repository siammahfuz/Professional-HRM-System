@php $job = $job ?? null; @endphp
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label required">Job title</label>
        <input type="text" name="title" value="{{ old('title', $job?->title) }}" class="form-control" maxlength="150" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Category</label>
        <select name="job_category_id" class="form-select">
            <option value="">Uncategorized</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('job_category_id', $job?->job_category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Department</label>
        <select name="department_id" class="form-select" required>
            <option value="">Select department</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected(old('department_id', $job?->department_id) == $department->id)>{{ $department->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Designation</label>
        <select name="designation_id" class="form-select">
            <option value="">Not specified</option>
            @foreach (\App\Models\Designation::orderBy('title')->get() as $designation)
                <option value="{{ $designation->id }}" @selected(old('designation_id', $job?->designation_id) == $designation->id)>{{ $designation->title }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Vacancies</label>
        <input type="number" name="vacancies" value="{{ old('vacancies', $job?->vacancies ?? 1) }}" class="form-control" min="1" max="100" required>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Employment type</label>
        <select name="employment_type" class="form-select" required>
            @foreach (['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'intern' => 'Intern', 'temporary' => 'Temporary'] as $value => $label)
                <option value="{{ $value }}" @selected(old('employment_type', $job?->employment_type ?? 'full_time') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Work mode</label>
        <select name="work_mode" class="form-select" required>
            @foreach (['onsite' => 'On-site', 'remote' => 'Remote', 'hybrid' => 'Hybrid'] as $value => $label)
                <option value="{{ $value }}" @selected(old('work_mode', $job?->work_mode ?? 'onsite') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label required">Location</label>
        <input type="text" name="location" value="{{ old('location', $job?->location) }}" class="form-control" maxlength="120" placeholder="e.g. Dubai, UAE" required>
    </div>
    <div class="col-md-2">
        <label class="form-label">Exp. min (yrs)</label>
        <input type="number" name="experience_min" value="{{ old('experience_min', $job?->experience_min) }}" class="form-control" min="0" max="50">
    </div>
    <div class="col-md-2">
        <label class="form-label">Exp. max (yrs)</label>
        <input type="number" name="experience_max" value="{{ old('experience_max', $job?->experience_max) }}" class="form-control" min="0" max="50">
    </div>
    <div class="col-md-4">
        <label class="form-label">Salary min</label>
        <input type="number" step="0.01" name="salary_min" value="{{ old('salary_min', $job?->salary_min) }}" class="form-control" min="0">
    </div>
    <div class="col-md-4">
        <label class="form-label">Salary max</label>
        <input type="number" step="0.01" name="salary_max" value="{{ old('salary_max', $job?->salary_max) }}" class="form-control" min="0">
    </div>
    <div class="col-md-4">
        <label class="form-label required">Status</label>
        <select name="status" class="form-select" required>
            @foreach (['open' => 'Open', 'on_hold' => 'On hold', 'closed' => 'Closed', 'draft' => 'Draft'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $job?->status ?? 'open') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label required">Posted date</label>
        <input type="date" name="posted_date" value="{{ old('posted_date', $job?->posted_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="form-control" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Closing date</label>
        <input type="date" name="closing_date" value="{{ old('closing_date', $job?->closing_date?->format('Y-m-d')) }}" class="form-control">
    </div>
    <div class="col-12">
        <label class="form-label required">Description</label>
        <textarea name="description" rows="4" class="form-control" required>{{ old('description', $job?->description) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Requirements</label>
        <textarea name="requirements" rows="4" class="form-control" placeholder="One requirement per line">{{ old('requirements', $job?->requirements) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label">Responsibilities</label>
        <textarea name="responsibilities" rows="4" class="form-control" placeholder="One responsibility per line">{{ old('responsibilities', $job?->responsibilities) }}</textarea>
    </div>
</div>
