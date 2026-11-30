<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditEvent::query()->with('user')->latest('id');

        if ($request->filled('event')) {
            $query->where('event', $request->string('event')->toString());
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->string('date_from')->toString());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->string('date_to')->toString());
        }

        $events = $query->paginate(30)->withQueryString();
        $eventTypes = AuditEvent::query()
            ->select('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        return view('admin.audit-logs', compact('events', 'eventTypes', 'users'));
    }
}
