<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $actionFilter = (string) $request->query('action', '');
        $userFilter = (string) $request->query('user_id', '');

        $logs = ActivityLog::with('user')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('description', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
                });
            })
            ->when($actionFilter !== '', fn ($q) => $q->where('action', 'like', "{$actionFilter}%"))
            ->when($userFilter !== '', fn ($q) => $q->where('user_id', (int) $userFilter))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('activity.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name', 'username']),
            'actionGroups' => [
                'auth' => 'Authentication',
                'staff' => 'Staff Management',
                'department' => 'Departments',
                'document' => 'Documents',
                'announcement' => 'Announcements',
                'profile' => 'Profile',
            ],
        ]);
    }
}

