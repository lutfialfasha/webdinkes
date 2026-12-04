<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InternApplication;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $pendingStatus = config('intern-applications.codes.pending');
        $acceptedStatus = config('intern-applications.codes.accepted');
        $rejectedStatus = config('intern-applications.codes.rejected');

        $summary = [
            'total' => InternApplication::query()->count(),
            'pending' => InternApplication::query()->where('status', $pendingStatus)->count(),
            'accepted' => InternApplication::query()->where('status', $acceptedStatus)->count(),
            'rejected' => InternApplication::query()->where('status', $rejectedStatus)->count(),
        ];

        $latestApplications = InternApplication::query()
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('dashboard.admin.index', [
            'summary' => $summary,
            'latestApplications' => $latestApplications,
        ]);
    }
}
