<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ItemListing;
use App\Models\SharingRequest;
use App\Models\Transaction;
use App\Support\Roles;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    // UI-02 Student Home
    public function index()
    {
        $user = auth()->user();

        if (Roles::isAdmin($user)) {
            return redirect()->route('admin.dashboard');
        }

        $uid = $user->id;
        $today = today();
        $photos = fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id');

        // ---- "Needs your attention" ----
        // Loans where the user is the borrower and nothing has been returned yet
        $loans = Transaction::where('status', 'Active')
            ->whereHas('sharingRequest', fn ($q) => $q->where('requester_id', $uid))
            ->with(['itemReturn', 'sharingRequest.itemListing:id,item_name,pickup_location'])
            ->orderBy('end_date')
            ->get()
            ->filter(fn ($t) => ! $t->itemReturn);

        $attention = collect();

        foreach ($loans as $t) {
            if ((int) $today->diffInDays($t->end_date, false) < 0) {
                $attention->push([
                    'tone' => 'danger', 'icon' => 'alert',
                    'title' => $t->sharingRequest->itemListing->item_name . ' is overdue',
                    'text' => 'Was due ' . $t->end_date->format('j M Y') . '. Return it as soon as you can.',
                    'href' => route('transactions.show', $t), 'action' => 'Return item',
                ]);
            }
        }

        $pending = SharingRequest::where('status', 'Pending')
            ->whereHas('itemListing', fn ($l) => $l->where('owner_id', $uid))
            ->count();
        if ($pending > 0) {
            $attention->push([
                'tone' => 'info', 'icon' => 'inbox',
                'title' => $pending . ' ' . Str::plural('request', $pending) . ' waiting for your decision',
                'text' => 'Accept or reject before the start dates.',
                'href' => route('requests.index'), 'action' => 'Review requests',
            ]);
        }

        $toConfirm = Transaction::where('status', 'Active')
            ->whereHas('sharingRequest.itemListing', fn ($l) => $l->where('owner_id', $uid))
            ->whereHas('itemReturn', fn ($r) => $r->where('status', 'Awaiting Confirmation'))
            ->with(['itemReturn', 'sharingRequest.requester:id,name', 'sharingRequest.itemListing:id,item_name'])
            ->get();
        foreach ($toConfirm as $t) {
            $attention->push([
                'tone' => 'warning', 'icon' => 'package',
                'title' => 'Confirm the return of ' . $t->sharingRequest->itemListing->item_name,
                'text' => $t->sharingRequest->requester->name . ' marked it returned on ' . $t->itemReturn->return_date->format('j M') . '.',
                'href' => route('returns.show', $t), 'action' => 'Confirm return',
            ]);
        }

        foreach ($loans as $t) {
            $days = (int) $today->diffInDays($t->end_date, false);
            if ($days >= 0 && $days <= 3) {
                $when = $days === 0 ? 'due today' : ($days === 1 ? 'due tomorrow' : "due in {$days} days");
                $attention->push([
                    'tone' => 'neutral', 'icon' => 'calendar-clock',
                    'title' => $t->sharingRequest->itemListing->item_name . ' is ' . $when,
                    'text' => 'Return by ' . $t->end_date->format('j M Y') . ' at ' . $t->sharingRequest->itemListing->pickup_location . '.',
                    'href' => route('transactions.show', $t), 'action' => 'View loan',
                ]);
            }
        }
        $attention = $attention->take(6);

        // ---- Browse by category ----
        $counts = ItemListing::where('listing_status', 'Published')
            ->selectRaw('category_id, count(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');
        $categories = Category::orderBy('category_name')->get(['id', 'category_name']);

        // ---- Newly available: six most recent items the user can request ----
        $listings = ItemListing::where('listing_status', 'Published')
            ->where('availability', 'Available')
            ->where('owner_id', '!=', $uid)
            ->with(['category', 'listingType', 'photos' => $photos])
            ->latest()
            ->limit(6)
            ->get();

        return view('home', [
            'firstName' => Str::before($user->name, ' '),
            'attention' => $attention,
            'categories' => $categories,
            'counts' => $counts,
            'listings' => $listings,
        ]);
    }
}
