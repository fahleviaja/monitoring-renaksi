<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\Institution;
use App\Models\User;
use App\Services\AuditLogPresenter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request, AuditLogPresenter $presenter): View
    {
        $query = AuditEvent::query()->with('user.institution')->latest('id');
        $categoryEvents = AuditEvent::categoryEvents();

        if ($request->filled('category')) {
            $selectedCategory = $request->string('category')->toString();
            if (array_key_exists($selectedCategory, $categoryEvents)) {
                $query->whereIn('event', $categoryEvents[$selectedCategory]);
            }
        }

        if ($request->filled('event')) {
            $query->where('event', $request->string('event')->toString());
        }

        if ($request->filled('institution')) {
            $institutionId = $request->integer('institution');
            $query->where(function ($subQuery) use ($institutionId): void {
                $subQuery
                    ->whereHas('user', fn ($userQuery) => $userQuery->where('institution_id', $institutionId))
                    ->orWhere('after->institution_id', $institutionId)
                    ->orWhere('before->institution_id', $institutionId);
            });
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
        $presentedEvents = $presenter->present($events->getCollection());

        $eventTypes = AuditEvent::query()
            ->select('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event')
            ->mapWithKeys(fn (string $eventType): array => [
                $eventType => (new AuditEvent(['event' => $eventType]))->event_label,
            ]);
        $categories = array_keys($categoryEvents);
        $institutions = Institution::query()->orderBy('name')->get(['id', 'name']);
        $users = User::query()->with('institution')->orderBy('name')->get(['id', 'name', 'email', 'institution_id']);

        return view('admin.audit-logs', compact('events', 'presentedEvents', 'categories', 'eventTypes', 'institutions', 'users'));
    }
}
