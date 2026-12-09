<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $query = Employee::with(['department', 'designation', 'manager']);

        if ($term = $request->string('q')->trim()->toString()) {
            $query->search($term);
        }
        if ($request->filled('department')) {
            $query->where('department_id', $request->integer('department'));
        }
        if ($request->filled('designation')) {
            $query->where('designation_id', $request->integer('designation'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('employment_type')) {
            $query->where('employment_type', $request->string('employment_type'));
        }

        $sort = $request->string('sort', 'latest')->toString();
        match ($sort) {
            'name' => $query->orderBy('first_name')->orderBy('last_name'),
            'oldest' => $query->orderBy('joining_date'),
            default => $query->latest('joining_date'),
        };

        $employees = $query->paginate(12)->withQueryString();

        $stats = [
            'total' => Employee::count(),
            'active' => Employee::where('status', 'active')->count(),
            'on_leave' => Employee::where('status', 'on_leave')->count(),
            'departments' => Department::count(),
        ];

        return view('employees.index', [
            'employees' => $employees,
            'departments' => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('title')->get(),
            'stats' => $stats,
        ]);
    }

    public function create(): View
    {
        return view('employees.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['employee_code'] = $data['employee_code'] ?: Employee::nextCode();

        $employee = DB::transaction(function () use ($request, $data) {
            $user = null;

            if ($request->boolean('create_account')) {
                $user = User::create([
                    'name' => trim($data['first_name'].' '.$data['last_name']),
                    'email' => $data['email'],
                    'password' => Hash::make($request->input('password', 'Password@123')),
                    'role_id' => $request->integer('role_id') ?: Role::where('slug', User::ROLE_EMPLOYEE)->value('id'),
                    'phone' => $data['phone'],
                    'is_active' => true,
                ]);
                $user->roles()->sync([$user->role_id]);
            }

            $data['user_id'] = $user?->id;

            if ($request->hasFile('photo')) {
                $data['photo'] = $request->file('photo')->store('employees/photos', 'public');
            }

            $employee = Employee::create($data);

            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $file) {
                    if (! $file->isValid()) {
                        continue;
                    }
                    $path = $file->store('employees/documents/'.$employee->id, 'public');
                    $employee->documents()->create([
                        'title' => $file->getClientOriginalName(),
                        'document_type' => 'other',
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'file_size' => $file->getSize(),
                        'uploaded_by' => auth()->id(),
                    ]);
                }
            }

            return $employee;
        });

        AuditLog::record('employee_created', 'employees', 'Created employee '.$employee->full_name, $employee);

        return redirect()->route('employees.show', $employee)
            ->with('success', $employee->full_name.' was added to the employee directory.');
    }

    public function show(Employee $employee): View
    {
        $employee->load([
            'department', 'designation', 'manager', 'subordinates', 'documents',
            'education', 'experiences', 'salaryStructure', 'leaveBalances.leaveType',
            'user.role',
        ]);

        $attendance = $employee->attendances()->latest('date')->limit(10)->get();
        $leaves = $employee->leaveApplications()->with('leaveType')->latest()->limit(8)->get();
        $recentPayroll = $employee->payrolls()->latest('year')->latest('month')->limit(6)->get();
        $reviews = $employee->reviews()->with('reviewer')->latest()->limit(5)->get();

        return view('employees.show', compact('employee', 'attendance', 'leaves', 'recentPayroll', 'reviews'));
    }

    public function edit(Employee $employee): View
    {
        return view('employees.edit', array_merge($this->formData(), ['employee' => $employee]));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validated($request, $employee);

        if ($request->hasFile('photo')) {
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }
            $data['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }

        $employee->update($data);

        if ($employee->user) {
            $employee->user->update([
                'name' => $employee->full_name,
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);
        }

        AuditLog::record('employee_updated', 'employees', 'Updated employee '.$employee->full_name, $employee);

        return redirect()->route('employees.show', $employee)->with('success', 'Employee record updated.');
    }

    public function archive(Employee $employee): RedirectResponse
    {
        if ($employee->user_id === auth()->id()) {
            return back()->with('error', 'You cannot archive your own employee record.');
        }

        $employee->update(['status' => 'terminated', 'exit_date' => $employee->exit_date ?? today()]);
        $employee->delete();

        AuditLog::record('employee_archived', 'employees', 'Archived employee '.$employee->full_name, $employee);

        return redirect()->route('employees.index')->with('success', $employee->full_name.' was archived.');
    }

    public function restore(int $id): RedirectResponse
    {
        $employee = Employee::withTrashed()->findOrFail($id);
        $employee->restore();
        $employee->update(['status' => 'active', 'exit_date' => null]);

        AuditLog::record('employee_restored', 'employees', 'Restored employee '.$employee->full_name, $employee);

        return redirect()->route('employees.show', $employee)->with('success', 'Employee restored.');
    }

    public function storeEducation(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'degree' => ['required', 'string', 'max:150'],
            'institution' => ['required', 'string', 'max:150'],
            'field_of_study' => ['nullable', 'string', 'max:150'],
            'start_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'end_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'grade' => ['nullable', 'string', 'max:60'],
        ]);

        $employee->education()->create($data);

        return back()->with('success', 'Education record added.');
    }

    public function destroyEducation(Employee $employee, int $education): RedirectResponse
    {
        $employee->education()->whereKey($education)->delete();

        return back()->with('success', 'Education record removed.');
    }

    public function storeExperience(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'company' => ['required', 'string', 'max:150'],
            'designation' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $employee->experiences()->create($data);

        return back()->with('success', 'Work experience added.');
    }

    public function destroyExperience(Employee $employee, int $experience): RedirectResponse
    {
        $employee->experiences()->whereKey($experience)->delete();

        return back()->with('success', 'Work experience removed.');
    }

    public function storeDocument(Request $request, Employee $employee): RedirectResponse
    {
        $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'document_type' => ['required', 'string', 'max:60'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $file = $request->file('file');
        $path = $file->store('employees/documents/'.$employee->id, 'public');

        $employee->documents()->create([
            'title' => $request->string('title'),
            'document_type' => $request->string('document_type'),
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'expires_at' => $request->input('expires_at'),
            'uploaded_by' => auth()->id(),
        ]);

        AuditLog::record('document_uploaded', 'employees', 'Uploaded document for '.$employee->full_name, $employee);

        return back()->with('success', 'Document uploaded.');
    }

    public function downloadDocument(Employee $employee, int $document): StreamedResponse
    {
        $doc = $employee->documents()->findOrFail($document);

        abort_unless(Storage::disk('public')->exists($doc->file_path), 404, 'File not found.');

        return Storage::disk('public')->download($doc->file_path, $doc->file_name ?: basename($doc->file_path));
    }

    public function destroyDocument(Employee $employee, int $document): RedirectResponse
    {
        $doc = $employee->documents()->findOrFail($document);

        Storage::disk('public')->delete($doc->file_path);
        $doc->delete();

        return back()->with('success', 'Document deleted.');
    }

    protected function validated(Request $request, ?Employee $employee = null): array
    {
        $id = $employee?->id;

        $rules = [
            'employee_code' => ['nullable', 'string', 'max:30', Rule::unique('employees', 'employee_code')->ignore($id)],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', Rule::unique('employees', 'email')->ignore($id)],
            'personal_email' => ['nullable', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['required', 'in:male,female,other'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'marital_status' => ['nullable', 'in:single,married,divorced,widowed'],
            'blood_group' => ['nullable', 'string', 'max:6'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:60'],
            'department_id' => ['required', 'exists:departments,id'],
            'designation_id' => ['required', 'exists:designations,id'],
            'manager_id' => ['nullable', 'exists:employees,id'],
            'joining_date' => ['required', 'date'],
            'employment_type' => ['required', 'in:full_time,part_time,contract,intern'],
            'status' => ['required', 'in:active,probation,on_leave,resigned,terminated'],
            'work_location' => ['nullable', 'string', 'max:120'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'bank_branch' => ['nullable', 'string', 'max:120'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'documents.*' => ['nullable', 'file', 'max:5120'],
        ];

        $data = $request->validate($rules);

        if (! empty($data['joining_date'])) {
            $data['probation_end_date'] = \Carbon\Carbon::parse($data['joining_date'])->addMonths(3)->toDateString();
            $data['confirmation_date'] = $data['probation_end_date'];
        }

        return $data;
    }

    protected function formData(): array
    {
        return [
            'departments' => Department::orderBy('name')->get(),
            'designations' => Designation::with('department')->orderBy('title')->get(),
            'managers' => Employee::active()->orderBy('first_name')->get(),
            'roles' => Role::orderBy('name')->get(),
        ];
    }
}
