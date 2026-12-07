<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemListing;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardController extends Controller
{
    // UI-18 Admin Dashboard
    public function index()
    {
        $pendingReports = null; // stays null until the reports table exists
        if (Schema::hasTable('reports')) {
            try {
                $pendingReports = DB::table('reports')->where('status', 'Pending')->count();
            } catch (QueryException $e) {
                $pendingReports = null;
            }
        }

        $stats = [
            'students' => Roles::students(User::query())->where('account_status', 'Active')->count(),
            'items' => ItemListing::where('listing_status', 'Published')->count(),
            'active_transactions' => Transaction::where('status', 'Active')->count(),
            'pending_reports' => $pendingReports,
        ];

        $recent = Transaction::with([
            'sharingRequest.requester:id,name',
            'sharingRequest.itemListing:id,item_name,owner_id',
            'sharingRequest.itemListing.owner:id,name',
        ])->latest()->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'recent'));
    }
}
