<?php

namespace App\Http\Controllers;

use App\Models\BorrowerBlacklist;
use App\Models\SharingRequest;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TransactionController extends Controller
{
    // UI-13 My Transactions (Pending / Active / Completed tabs)
    public function index(Request $request): View
    {
        $uid = auth()->id();
        $tab = in_array($request->query('tab'), ['pending', 'active', 'completed'], true)
            ? $request->query('tab') : 'pending';

        $photos = fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id');

        // Transactions where the user is the borrower or the owner
        $transactionsOf = fn (string $status) => Transaction::where('status', $status)
            ->whereHas('sharingRequest', function ($q) use ($uid) {
                $q->where(function ($w) use ($uid) {
                    $w->where('requester_id', $uid)
                        ->orWhereHas('itemListing', fn ($l) => $l->where('owner_id', $uid));
                });
            });

        $counts = [
            'pending' => SharingRequest::where('requester_id', $uid)->where('status', 'Pending')->count(),
            'active' => $transactionsOf('Active')->count(),
            'completed' => $transactionsOf('Completed')->count(),
        ];

        $requests = collect();
        $closedRequests = collect();
        $transactions = collect();

        if ($tab === 'pending') {
            $allRequests = SharingRequest::query()
                ->where('requester_id', $uid)
                ->whereIn('status', ['Pending', 'Rejected', 'Cancelled'])
                ->with(['itemListing.owner:id,name', 'itemListing.photos' => $photos])
                ->latest()
                ->get();
            $requests = $allRequests->where('status', 'Pending')->values();
            $closedRequests = $allRequests->whereIn('status', ['Rejected', 'Cancelled'])->values();
        } else {
            $transactions = $transactionsOf($tab === 'active' ? 'Active' : 'Completed')
                ->with([
                    'itemReturn',
                    'reviews',
                    'sharingRequest.requester:id,name',
                    'sharingRequest.itemListing.owner:id,name',
                    'sharingRequest.itemListing.photos' => $photos,
                ])
                ->latest()
                ->get();
        }

        $incomingCount = SharingRequest::query()
            ->where('status', 'Pending')
            ->whereHas('itemListing', fn ($l) => $l->where('owner_id', $uid))
            ->count();

        return view('transactions.index', compact('tab', 'counts', 'requests', 'closedRequests', 'transactions', 'incomingCount'));
    }

    // UI-14 Active Transaction / transaction detail (borrower or owner)
    public function show(Transaction $transaction): View
    {
        $transaction->load([
            'itemReturn',
            'reviews:id,transaction_id,author_id,review_type',
            'sharingRequest.requester:id,name,email,phone_number,member_since,created_at',
            'sharingRequest.itemListing.owner:id,name,email,phone_number,member_since,created_at',
            'sharingRequest.itemListing.listingType:id,type_name',
            'sharingRequest.itemListing.photos' => fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id'),
        ]);

        $sr = $transaction->sharingRequest;
        $listing = $sr->itemListing;
        $uid = (int) auth()->id();
        $isBorrower = (int) $sr->requester_id === $uid;
        $isOwner = (int) $listing->owner_id === $uid;
        abort_unless($isBorrower || $isOwner, 403);

        // positive = days left, negative = days overdue
        $daysLeft = (int) Carbon::today()->diffInDays($transaction->end_date, false);
        $isBlocked = $isOwner && BorrowerBlacklist::query()
            ->where('owner_id', $uid)
            ->where('blocked_user_id', $sr->requester_id)
            ->exists();

        return view('transactions.show', compact(
            'transaction',
            'sr',
            'listing',
            'isBorrower',
            'isOwner',
            'daysLeft',
            'isBlocked',
        ));
    }
}
