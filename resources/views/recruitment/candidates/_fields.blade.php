@php $candidate = $candidate ?? null; @endphp
<div class="row g-3">
    <div class="col-md-6"><label class="form-label required">First name</label><input type="text" name="first_name" value="{{ old('first_name', $candidate?->first_name) }}" class="form-control" maxlength="80" required></div>
    <div class="col-md-6"><label class="form-label required">Last name</label><input type="text" name="last_name" value="{{ old('last_name', $candidate?->last_name) }}" class="form-control" maxlength="80" required></div>
    <div class="col-md-6"><label class="form-label required">Email</label><input type="email" name="email" value="{{ old('email', $candidate?->email) }}" class="form-control" maxlength="150" required></div>
    <div class="col-md-6"><label class="form-label required">Phone</label><input type="text" name="phone" value="{{ old('phone', $candidate?->phone) }}" class="form-control" maxlength="30" required></div>
    <div class="col-md-6"><label class="form-label">Current company</label><input type="text" name="current_company" value="{{ old('current_company', $candidate?->current_company) }}" class="form-control" maxlength="120"></div>
    <div class="col-md-6"><label class="form-label">Current designation</label><input type="text" name="current_designation" value="{{ old('current_designation', $candidate?->current_designation) }}" class="form-control" maxlength="120"></div>
    <div class="col-md-3"><label class="form-label">Experience (yrs)</label><input type="number" step="0.5" name="experience_years" value="{{ old('experience_years', $candidate?->experience_years) }}" class="form-control" min="0" max="60"></div>
    <div class="col-md-3"><label class="form-label">Current salary</label><input type="number" step="0.01" name="current_salary" value="{{ old('current_salary', $candidate?->current_salary) }}" class="form-control" min="0"></div>
    <div class="col-md-3"><label class="form-label">Expected salary</label><input type="number" step="0.01" name="expected_salary" value="{{ old('expected_salary', $candidate?->expected_salary) }}" class="form-control" min="0"></div>
    <div class="col-md-3"><label class="form-label">Notice period</label><input type="text" name="notice_period" value="{{ old('notice_period', $candidate?->notice_period) }}" class="form-control" maxlength="40" placeholder="e.g. 30 days"></div>
    <div class="col-md-4">
        <label class="form-label">Gender</label>
        <select name="gender" class="form-select">
            <option value="">Not specified</option>
            @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                <option value="{{ $value }}" @selected(old('gender', $candidate?->gender) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4"><label class="form-label">Date of birth</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth', $candidate?->date_of_birth?->format('Y-m-d')) }}" class="form-control"></div>
    <div class="col-md-4">
        <label class="form-label">Source</label>
        <input type="text" name="source" value="{{ old('source', $candidate?->source) }}" class="form-control" maxlength="60" placeholder="LinkedIn, Referral, Website…">
    </div>
    <div class="col-12"><label class="form-label">Skills</label><textarea name="skills" rows="2" class="form-control" maxlength="1000" placeholder="Comma separated skills">{{ old('skills', $candidate?->skills) }}</textarea></div>
    <div class="col-md-6"><label class="form-label">LinkedIn URL</label><input type="url" name="linkedin_url" value="{{ old('linkedin_url', $candidate?->linkedin_url) }}" class="form-control" maxlength="255"></div>
    <div class="col-md-6"><label class="form-label">Portfolio URL</label><input type="url" name="portfolio_url" value="{{ old('portfolio_url', $candidate?->portfolio_url) }}" class="form-control" maxlength="255"></div>
    <div class="col-md-6"><label class="form-label">Address</label><input type="text" name="address" value="{{ old('address', $candidate?->address) }}" class="form-control" maxlength="255"></div>
    <div class="col-md-6"><label class="form-label">Resume (PDF/DOC, max 5MB)</label><input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx"></div>
    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" rows="2" class="form-control" maxlength="2000">{{ old('notes', $candidate?->notes) }}</textarea></div>
</div>
