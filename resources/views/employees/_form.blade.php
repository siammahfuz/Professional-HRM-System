@php
    $editing = isset($employee);
    $action = $editing ? route('employees.update', $employee) : route('employees.store');
@endphp

<form action="{{ $action }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><div><h5>Personal Information</h5><div class="card-subtitle">Basic identity and contact details</div></div></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Employee ID</label>
                            <input type="text" name="employee_code" value="{{ old('employee_code', $employee->employee_code ?? '') }}" class="form-control" placeholder="Auto-generated (e.g. EMP-0026)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Work email</label>
                            <input type="email" name="email" value="{{ old('email', $employee->email ?? '') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">First name</label>
                            <input type="text" name="first_name" value="{{ old('first_name', $employee->first_name ?? '') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Last name</label>
                            <input type="text" name="last_name" value="{{ old('last_name', $employee->last_name ?? '') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Personal email</label>
                            <input type="email" name="personal_email" value="{{ old('personal_email', $employee->personal_email ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $employee->phone ?? '') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Alternate phone</label>
                            <input type="text" name="alternate_phone" value="{{ old('alternate_phone', $employee->alternate_phone ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Gender</label>
                            <select name="gender" class="form-select" required>
                                <option value="">Select gender</option>
                                @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('gender', $employee->gender ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Date of birth</label>
                            <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $employee?->date_of_birth?->format('Y-m-d')) }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Marital status</label>
                            <select name="marital_status" class="form-select">
                                <option value="">Select</option>
                                @foreach (['single' => 'Single', 'married' => 'Married', 'divorced' => 'Divorced', 'widowed' => 'Widowed'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('marital_status', $employee->marital_status ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Blood group</label>
                            <input type="text" name="blood_group" value="{{ old('blood_group', $employee->blood_group ?? '') }}" class="form-control" placeholder="O+">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nationality</label>
                            <input type="text" name="nationality" value="{{ old('nationality', $employee->nationality ?? '') }}" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" value="{{ old('address', $employee->address ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">City</label>
                            <input type="text" name="city" value="{{ old('city', $employee->city ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">State</label>
                            <input type="text" name="state" value="{{ old('state', $employee->state ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Country</label>
                            <input type="text" name="country" value="{{ old('country', $employee->country ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Postal code</label>
                            <input type="text" name="postal_code" value="{{ old('postal_code', $employee->postal_code ?? '') }}" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><div><h5>Employment Details</h5><div class="card-subtitle">Role, department and reporting line</div></div></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required">Department</label>
                            <select name="department_id" class="form-select" required>
                                <option value="">Select department</option>
                                @foreach ($departments as $department)
                                    <option value="{{ $department->id }}" @selected(old('department_id', $employee->department_id ?? '') == $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Designation</label>
                            <select name="designation_id" class="form-select" required>
                                <option value="">Select designation</option>
                                @foreach ($designations as $designation)
                                    <option value="{{ $designation->id }}" @selected(old('designation_id', $employee->designation_id ?? '') == $designation->id)>{{ $designation->title }} — {{ $designation->department?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Reporting manager</label>
                            <select name="manager_id" class="form-select">
                                <option value="">No manager</option>
                                @foreach ($managers as $manager)
                                    <option value="{{ $manager->id }}" @selected(old('manager_id', $employee->manager_id ?? '') == $manager->id)>{{ $manager->full_name }} ({{ $manager->employee_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Joining date</label>
                            <input type="date" name="joining_date" value="{{ old('joining_date', $employee?->joining_date?->format('Y-m-d')) }}" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required">Employment type</label>
                            <select name="employment_type" class="form-select" required>
                                @foreach (['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'intern' => 'Intern'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('employment_type', $employee->employment_type ?? 'full_time') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required">Status</label>
                            <select name="status" class="form-select" required>
                                @foreach (['active' => 'Active', 'probation' => 'Probation', 'on_leave' => 'On leave', 'resigned' => 'Resigned', 'terminated' => 'Terminated'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $employee->status ?? 'active') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Work location</label>
                            <input type="text" name="work_location" value="{{ old('work_location', $employee->work_location ?? '') }}" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><div><h5>Emergency Contact</h5><div class="card-subtitle">Who we contact in an emergency</div></div></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Contact name</label>
                            <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $employee->emergency_contact_name ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Contact phone</label>
                            <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $employee->emergency_contact_phone ?? '') }}" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Relationship</label>
                            <input type="text" name="emergency_contact_relation" value="{{ old('emergency_contact_relation', $employee->emergency_contact_relation ?? '') }}" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h5>Profile Photo</h5></div>
                <div class="card-body text-center">
                    <img id="photoPreview" src="{{ $employee?->photoUrl() ?? asset('images/avatar-placeholder.svg') }}" class="avatar avatar-xl mx-auto mb-3" alt="">
                    <input type="file" name="photo" class="form-control" accept="image/*" data-preview="#photoPreview">
                    <div class="form-text">JPG or PNG, max 2 MB.</div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5>Bank & Tax</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Bank name</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name', $employee->bank_name ?? '') }}" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Account number</label>
                        <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $employee->bank_account_number ?? '') }}" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Branch</label>
                        <input type="text" name="bank_branch" value="{{ old('bank_branch', $employee->bank_branch ?? '') }}" class="form-control">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Tax ID / SSN</label>
                        <input type="text" name="tax_id" value="{{ old('tax_id', $employee->tax_id ?? '') }}" class="form-control">
                    </div>
                </div>
            </div>

            @unless ($editing)
                <div class="card mb-3">
                    <div class="card-header"><h5>System Account</h5></div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="create_account" id="create_account" value="1" @checked(old('create_account', true))>
                            <label class="form-check-label" for="create_account">Create a login account</label>
                        </div>
                        <label class="form-label">Role</label>
                        <select name="role_id" class="form-select mb-3">
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <label class="form-label">Temporary password</label>
                        <input type="text" name="password" class="form-control" placeholder="Password@123">
                        <div class="form-text">Share this with the employee. They can change it after first sign-in.</div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><h5>Documents</h5></div>
                    <div class="card-body">
                        <input type="file" name="documents[]" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        <div class="form-text">Optional. Contracts, ID, certificates — max 5 MB each.</div>
                    </div>
                </div>
            @endunless

            <div class="card mb-3">
                <div class="card-header"><h5>Notes</h5></div>
                <div class="card-body">
                    <textarea name="notes" rows="4" class="form-control" placeholder="Internal notes about this employee…">{{ old('notes', $employee->notes ?? '') }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <a href="{{ $editing ? route('employees.show', $employee) : route('employees.index') }}" class="btn btn-light">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-{{ $editing ? 'floppy-disk' : 'user-plus' }}"></i> {{ $editing ? 'Save changes' : 'Create employee' }}</button>
    </div>
</form>
