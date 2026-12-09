<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user');

        if ($request->filled('module')) {
            $query->where('module', $request->string('module'));
        }
        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }
        if ($request->filled('user')) {
            $query->where('user_id', $request->integer('user'));
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->date('to'));
        }
        if ($term = $request->string('q')->trim()->toString()) {
            $query->where(fn ($q) => $q->where('description', 'like', "%{$term}%")
                ->orWhere('action', 'like', "%{$term}%"));
        }

        return view('audit.index', [
            'logs' => $query->latest()->paginate(30)->withQueryString(),
            'modules' => AuditLog::select('module')->distinct()->orderBy('module')->pluck('module'),
            'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
            'users' => User::orderBy('name')->get(),
        ]);
    }
}
