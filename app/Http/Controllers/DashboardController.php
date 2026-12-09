<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing(['roles', 'departments']);

        $stats = [
            'employees' => User::count(),
            'announcements' => Announcement::visibleTo($user)->where('status', 'published')->count(),
            'documents' => Document::visibleTo($user)->where('status', 'published')->count(),
            'departments' => Department::count(),
        ];

        $pinnedAnnouncements = Announcement::with('author')
            ->visibleTo($user)
            ->where('status', 'published')
            ->orderByDesc('is_pinned')
            ->latest()
            ->take(4)
            ->get()
            ->map(fn (Announcement $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'category' => $a->category,
                'author' => $a->author?->name ?? 'TeamBoard',
                'created_at' => $a->created_at?->format('M d, Y') ?? '',
            ]);

        $recentDocuments = Document::with('files')
            ->visibleTo($user)
            ->where('status', 'published')
            ->latest()
            ->take(4)
            ->get()
            ->map(function (Document $d): array {
                $firstFile = $d->files->first();

                return [
                    'id' => $d->id,
                    'title' => $d->title,
                    'file_type' => strtoupper($firstFile?->file_type ?? 'FILE'),
                    'file_size' => $d->total_size,
                ];
            });

        return view('dashboard.index', [
            'stats' => $stats,
            'pinnedAnnouncements' => $pinnedAnnouncements,
            'recentDocuments' => $recentDocuments,
        ]);
    }
}
