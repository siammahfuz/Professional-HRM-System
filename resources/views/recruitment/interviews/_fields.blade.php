@php $interview = $interview ?? null; @endphp
<div class="row g-3">
    <div class="col-12">
        <label class="form-label required">Application</label>
        <select name="job_application_id" class="form-select" required>
            <option value="">Select application</option>
            @foreach ($applications as $application)
                <option value="{{ $application->id }}" @selected(old('job_application_id', $interview?->job_application_id) == $application->id)>
                    {{ $application->candidate?->full_name }} · {{ $application->job?->title }} ({{ $application->application_no }})
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6"><label class="form-label required">Round</label><input type="text" name="round" value="{{ old('round', $interview?->round ?? 'Technical round') }}" class="form-control" maxlength="120" required></div>
    <div class="col-md-6">
        <label class="form-label required">Type</label>
        <select name="type" class="form-select" required>
            @foreach (['in_person' => 'In person', 'video' => 'Video', 'phone' => 'Phone', 'assessment' => 'Assessment'] as $value => $label)
                <option value="{{ $value }}" @selected(old('type', $interview?->type ?? 'in_person') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6"><label class="form-label required">Date &amp; time</label><input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', $interview?->scheduled_at?->format('Y-m-d\TH:i')) }}" class="form-control" required></div>
    <div class="col-md-6"><label class="form-label required">Duration (min)</label><input type="number" name="duration_minutes" value="{{ old('duration_minutes', $interview?->duration_minutes ?? 45) }}" class="form-control" min="15" max="480" required></div>
    <div class="col-12"><label class="form-label">Location</label><input type="text" name="location" value="{{ old('location', $interview?->location) }}" class="form-control" maxlength="200" placeholder="Room / address"></div>
    <div class="col-12"><label class="form-label">Meeting link</label><input type="url" name="meeting_link" value="{{ old('meeting_link', $interview?->meeting_link) }}" class="form-control" maxlength="255" placeholder="https://…"></div>
    <div class="col-12">
        <label class="form-label">Interviewer</label>
        <select name="interviewer_id" class="form-select">
            <option value="">Unassigned</option>
            @foreach ($users as $interviewer)
                <option value="{{ $interviewer->id }}" @selected(old('interviewer_id', $interview?->interviewer_id) == $interviewer->id)>{{ $interviewer->name }}</option>
            @endforeach
        </select>
    </div>
</div>
