<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemListing;
use App\Models\Report;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    // UI-18 Admin Dashboard
    public function index(): View
    {
        $userStats = Roles::students(User::query())
            ->selectRaw(
                'COUNT(*) AS total_users, SUM(CASE WHEN account_status = ? THEN 1 ELSE 0 END) AS active_users',
                ['Active'],
            )
            ->first();
        $itemStats = ItemListing::query()
            ->selectRaw(
                'COUNT(*) AS total_items, SUM(CASE WHEN listing_status = ? THEN 1 ELSE 0 END) AS removed_items',
                ['Removed'],
            )
            ->first();
        $reportStats = Report::query()
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS pending_reports, SUM(CASE WHEN status = ? AND severity = ? THEN 1 ELSE 0 END) AS high_severity_reports',
                ['Pending', 'Pending', 'High'],
            )
            ->first();
        $overdueTransactions = Transaction::query()
            ->where('status', 'Active')
            ->whereDate('end_date', '<', today())
            ->whereDoesntHave('itemReturn')
            ->count();

        $stats = [
            'total_users' => (int) ($userStats->total_users ?? 0),
            'active_users' => (int) ($userStats->active_users ?? 0),
            'total_items' => (int) ($itemStats->total_items ?? 0),
            'removed_items' => (int) ($itemStats->removed_items ?? 0),
            'active_transactions' => Transaction::query()->where('status', 'Active')->count(),
            'overdue_transactions' => $overdueTransactions,
            'pending_reports' => (int) ($reportStats->pending_reports ?? 0),
            'high_severity_reports' => (int) ($reportStats->high_severity_reports ?? 0),
        ];

        $recentReports = Report::query()
            ->where('status', 'Pending')
            ->with([
                'targetAccount:id,name',
                'targetListing:id,item_name',
            ])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentReports' => $recentReports,
            'platformDate' => today()->format('j M Y'),
        ]);
    }
}
