<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $query = Announcement::with(['department', 'creator'])
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q').'%'));

        if (! auth()->user()->hasPermission('announcements.manage') || ! $request->boolean('all')) {
            $query->published()->where(fn ($q) => $q->where('audience', 'all')
                ->orWhere(fn ($q2) => $q2->where('audience', 'department')
                    ->where('department_id', auth()->user()->employee?->department_id)));
        }

        return view('announcements.index', [
            'announcements' => $query->orderByDesc('is_pinned')->latest('published_at')->paginate(9)->withQueryString(),
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function show(Announcement $announcement): View
    {
        $announcement->load(['department', 'creator']);

        return view('announcements.show', ['announcement' => $announcement]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'max:10000'],
            'category' => ['required', 'in:general,policy,event,holiday,urgent'],
            'audience' => ['required', 'in:all,department'],
            'department_id' => ['nullable', 'required_if:audience,department', 'exists:departments,id'],
            'is_pinned' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:published_at'],
        ]);

        $data['is_pinned'] = $request->boolean('is_pinned');
        $data['published_at'] = $data['published_at'] ?? now();
        $data['created_by'] = auth()->id();

        $announcement = Announcement::create($data);

        AuditLog::record('announcement_created', 'announcements', 'Published announcement '.$announcement->title, $announcement);

        return back()->with('success', 'Announcement published.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'max:10000'],
            'category' => ['required', 'in:general,policy,event,holiday,urgent'],
            'audience' => ['required', 'in:all,department'],
            'department_id' => ['nullable', 'required_if:audience,department', 'exists:departments,id'],
            'is_pinned' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $data['is_pinned'] = $request->boolean('is_pinned');
        $announcement->update($data);

        AuditLog::record('announcement_updated', 'announcements', 'Updated announcement '.$announcement->title, $announcement);

        return back()->with('success', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Announcement deleted.');
    }
}
