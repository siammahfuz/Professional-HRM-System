@php $goal = $goal ?? null; @endphp
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label required">Employee</label>
        <select name="employee_id" class="form-select" required>
            <option value="">Select employee</option>
            @foreach ($employees as $employee)
                <option value="{{ $employee->id }}" @selected(old('employee_id', $goal?->employee_id) == $employee->id)>{{ $employee->full_name }} ({{ $employee->employee_code }})</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label">Linked review</label>
        <select name="performance_review_id" class="form-select">
            <option value="">None</option>
            @foreach ($reviews as $review)
                <option value="{{ $review->id }}" @selected(old('performance_review_id', $goal?->performance_review_id) == $review->id)>{{ $review->review_no }} · {{ $review->employee?->full_name }} · {{ $review->period }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12"><label class="form-label required">Goal title</label><input type="text" name="title" value="{{ old('title', $goal?->title) }}" class="form-control" maxlength="150" required></div>
    <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control" maxlength="1000">{{ old('description', $goal?->description) }}</textarea></div>
    <div class="col-md-6"><label class="form-label">KPI</label><input type="text" name="kpi" value="{{ old('kpi', $goal?->kpi) }}" class="form-control" maxlength="255" placeholder="e.g. Customer satisfaction score"></div>
    <div class="col-md-6"><label class="form-label">Target</label><input type="text" name="target" value="{{ old('target', $goal?->target) }}" class="form-control" maxlength="255" placeholder="e.g. Reach 95%"></div>
    <div class="col-md-3"><label class="form-label">Weight (%)</label><input type="number" name="weight" value="{{ old('weight', $goal?->weight ?? 20) }}" class="form-control" min="0" max="100"></div>
    <div class="col-md-3"><label class="form-label">Due date</label><input type="date" name="due_date" value="{{ old('due_date', $goal?->due_date?->format('Y-m-d')) }}" class="form-control"></div>
    <div class="col-md-3"><label class="form-label">Progress (%)</label><input type="number" name="progress" value="{{ old('progress', $goal?->progress ?? 0) }}" class="form-control" min="0" max="100"></div>
    <div class="col-md-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            @foreach (['not_started' => 'Not started', 'in_progress' => 'In progress', 'completed' => 'Completed', 'overdue' => 'Overdue', 'cancelled' => 'Cancelled'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $goal?->status ?? 'not_started') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>
