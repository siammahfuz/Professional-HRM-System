<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\JobCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JobCategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        JobCategory::updateOrCreate(
            ['slug' => Str::slug($data['name'])],
            ['name' => $data['name'], 'description' => $data['description'] ?? null, 'is_active' => true]
        );

        return back()->with('success', 'Job category saved.');
    }

    public function destroy(JobCategory $jobCategory): RedirectResponse
    {
        if ($jobCategory->postings()->exists()) {
            return back()->with('error', 'This category is used by job postings and cannot be deleted.');
        }

        $jobCategory->delete();

        return back()->with('success', 'Category deleted.');
    }
}
