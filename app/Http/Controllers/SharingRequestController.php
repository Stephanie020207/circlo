<?php

namespace App\Http\Controllers;

use App\Models\BorrowerBlacklist;
use App\Models\ItemListing;
use App\Models\ItemReturn;
use App\Models\Review;
use App\Models\SharingRequest;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SharingRequestController extends Controller
{
    // Incoming requests for the logged-in user's own items (lender side); each row opens UI-12
    public function index(): View
    {
        $requests = SharingRequest::query()
            ->where('status', 'Pending')
            ->whereHas('itemListing', fn ($listing) => $listing->where('owner_id', auth()->id()))
            ->with([
                'requester:id,name',
                'itemListing.photos' => fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id'),
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return view('requests.index', compact('requests'));
    }

    // UI-11 Request Item (form)
    public function create(ItemListing $listing): View|RedirectResponse
    {
        $requestBlock = $this->blockReason($listing);

        if ($requestBlock !== null && $requestBlock['type'] === 'removed') {
            return redirect()->route('explore.index')->with('error', $requestBlock['message']);
        }

        $listing->load([
            'category',
            'listingType',
            'owner:id,name',
            'photos' => fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id'),
        ]);

        return view('requests.create', [
            'listing' => $listing,
            'requestBlock' => $requestBlock,
        ]);
    }

    // UI-11 submit: creates a Pending Sharing Request, then goes to UI-13
    public function store(Request $request, ItemListing $listing): RedirectResponse
    {
        if ($requestBlock = $this->blockReason($listing)) {
            return redirect()->route('explore.show', $listing)->with('error', $requestBlock['message']);
        }

        $data = $request->validate([
            'start_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'start_date.required' => 'Choose a start date.',
            'start_date.date_format' => 'Choose a valid start date.',
            'start_date.after_or_equal' => 'Start date is in the past. Choose today or a later date.',
            'end_date.required' => 'Choose an end date.',
            'end_date.date_format' => 'Choose a valid end date.',
            'end_date.after_or_equal' => 'End date is in the past. Choose today or a later date.',
            'note.max' => 'The note can be at most 500 characters.',
        ], [
            'start_date' => 'start date',
            'end_date' => 'end date',
        ]);

        if ($data['end_date'] < $data['start_date']) {
            return back()->withInput()->withErrors([
                'end_date' => 'End date is before the start date. Choose an end date on or after the start.',
            ]);
        }

        $days = (int) Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;
        $listing->loadMissing('listingType');

        if ($listing->listingType->type_name === 'Lending'
            && $listing->listingType->max_loan_days
            && $days > $listing->listingType->max_loan_days) {
            return back()->withInput()->withErrors([
                'end_date' => 'The loan period cannot be longer than '.$listing->listingType->max_loan_days.' days.',
            ]);
        }

        if ($listing->listingType->type_name === 'Renting'
            && $listing->listingType->min_rental_days
            && $days < $listing->listingType->min_rental_days) {
            return back()->withInput()->withErrors([
                'end_date' => 'The rental period must be at least '.$listing->listingType->min_rental_days.' days.',
            ]);
        }

        $result = DB::transaction(function () use ($data, $listing) {
            $lockedListing = ItemListing::query()->lockForUpdate()->findOrFail($listing->id);

            if ($requestBlock = $this->blockReason($lockedListing)) {
                return ['block' => $requestBlock];
            }

            if ($this->overlapsAccepted($lockedListing->id, $data['start_date'], $data['end_date'])) {
                return ['unavailable' => true];
            }

            $sharingRequest = new SharingRequest;
            $sharingRequest->requester_id = auth()->id();
            $sharingRequest->item_listing_id = $lockedListing->id;
            $sharingRequest->start_date = $data['start_date'];
            $sharingRequest->end_date = $data['end_date'];
            $sharingRequest->note = $data['note'] ?? null;
            $sharingRequest->status = 'Pending';
            $sharingRequest->save();

            return ['request' => $sharingRequest];
        });

        if (isset($result['block'])) {
            return redirect()->route('explore.show', $listing)->with('error', $result['block']['message']);
        }

        if (isset($result['unavailable'])) {
            return back()->withInput()->withErrors([
                'date_range' => 'Not available for these dates, choose another period.',
            ]);
        }

        return redirect()->route('transactions.index', ['tab' => 'pending'])
            ->with('success', 'Your request has been sent. The owner will review it.');
    }

    // UI-12 Request Detail (owner only)
    public function show(SharingRequest $sharingRequest): View
    {
        $this->ownerOnly($sharingRequest);

        $sharingRequest->load([
            'requester:id,name,email,student_id,member_since,phone_number,campus_pickup_point',
            'itemListing.category',
            'itemListing.listingType',
            'itemListing.photos' => fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id'),
            'transaction.itemReturn',
        ]);

        $requesterId = $sharingRequest->requester_id;
        $borrowerHistory = [
            'past_borrowings' => 0,
            'late_returns' => 0,
            'overall_rating' => null,
            'communication_rating' => null,
            'punctuality_rating' => null,
            'returned_condition_rating' => null,
            'reviews' => collect(),
        ];

        if ($sharingRequest->status === 'Pending') {
            $reviewStats = Review::query()
                ->where('review_type', 'user')
                ->where('reviewed_account_id', $requesterId)
                ->whereHas('transaction.sharingRequest', fn ($query) => $query->where('requester_id', $requesterId))
                ->selectRaw(
                    'AVG(rating) AS overall_rating, AVG(communication_rating) AS communication_rating, '.
                    'AVG(punctuality_rating) AS punctuality_rating, AVG(returned_condition_rating) AS returned_condition_rating'
                )
                ->first();
            $borrowerHistory = [
                'past_borrowings' => Transaction::query()
                    ->where('status', 'Completed')
                    ->whereHas('sharingRequest', fn ($query) => $query->where('requester_id', $requesterId))
                    ->count(),
                'late_returns' => ItemReturn::query()
                    ->where('is_late', true)
                    ->whereHas('transaction.sharingRequest', fn ($query) => $query->where('requester_id', $requesterId))
                    ->count(),
                'overall_rating' => $reviewStats->overall_rating,
                'communication_rating' => $reviewStats->communication_rating,
                'punctuality_rating' => $reviewStats->punctuality_rating,
                'returned_condition_rating' => $reviewStats->returned_condition_rating,
                'reviews' => Review::query()
                    ->where('review_type', 'user')
                    ->where('reviewed_account_id', $requesterId)
                    ->whereHas('transaction.sharingRequest', fn ($query) => $query->where('requester_id', $requesterId))
                    ->with('author:id,name')
                    ->latest()
                    ->limit(5)
                    ->get(),
            ];
        }

        $isBorrowerBlocked = BorrowerBlacklist::query()
            ->where('owner_id', auth()->id())
            ->where('blocked_user_id', $requesterId)
            ->exists();

        return view('requests.show', [
            'req' => $sharingRequest,
            'borrowerHistory' => $borrowerHistory,
            'isBorrowerBlocked' => $isBorrowerBlocked,
        ]);
    }

    public function accept(SharingRequest $sharingRequest)
    {
        $this->ownerOnly($sharingRequest);

        $error = DB::transaction(function () use ($sharingRequest) {
            $req = SharingRequest::whereKey($sharingRequest->id)->lockForUpdate()->first();
            $listing = ItemListing::whereKey($req->item_listing_id)->lockForUpdate()->first();

            if ($req->status !== 'Pending') {
                return 'This request can no longer be accepted (status: '.$req->status.').';
            }
            if ($listing->listing_status !== 'Published' || $listing->availability !== 'Available') {
                return 'This item is no longer available, so the request cannot be accepted.';
            }
            if ($this->overlapsAccepted($listing->id, $req->start_date->toDateString(), $req->end_date->toDateString(), $req->id)) {
                return 'Another accepted request already covers this period, so this request cannot be accepted.';
            }

            $req->status = 'Accepted';
            $req->save();

            $transaction = new Transaction;
            $transaction->sharing_request_id = $req->id;
            $transaction->start_date = $req->start_date;
            $transaction->end_date = $req->end_date;
            $transaction->status = 'Active';
            $transaction->total_price = $req->days() * (float) $listing->price_per_day;
            $transaction->save();

            $listing->availability = 'Booked';
            $listing->save();

            return null;
        });

        if ($error) {
            return redirect()->route('requests.show', $sharingRequest)->with('error', $error);
        }

        return redirect()->route('requests.show', $sharingRequest)
            ->with('success', 'Request accepted. A transaction has been created.');
    }

    public function reject(Request $request, SharingRequest $sharingRequest)
    {
        $this->ownerOnly($sharingRequest);

        $data = $request->validate(['rejection_reason' => 'nullable|string|max:255']);

        if ($sharingRequest->status !== 'Pending') {
            return redirect()->route('requests.show', $sharingRequest)
                ->with('error', 'This request can no longer be rejected (status: '.$sharingRequest->status.').');
        }

        $sharingRequest->status = 'Rejected';
        $sharingRequest->rejection_reason = $data['rejection_reason'] ?? null;
        $sharingRequest->save();

        return redirect()->route('requests.show', $sharingRequest)->with('success', 'Request rejected.');
    }

    // Borrower cancels their own pending request (from UI-13)
    public function cancel(SharingRequest $sharingRequest)
    {
        abort_unless((int) $sharingRequest->requester_id === (int) auth()->id(), 403);

        if ($sharingRequest->status !== 'Pending') {
            return redirect()->route('transactions.index', ['tab' => 'pending'])
                ->with('error', 'This request can no longer be cancelled because the owner has already decided.');
        }

        $sharingRequest->status = 'Cancelled';
        $sharingRequest->save();

        return redirect()->route('transactions.index', ['tab' => 'pending'])->with('success', 'Request cancelled.');
    }

    // ---------- helpers ----------

    private function ownerOnly(SharingRequest $sharingRequest): void
    {
        $sharingRequest->loadMissing('itemListing');
        abort_unless((int) $sharingRequest->itemListing->owner_id === (int) auth()->id(), 403);
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function blockReason(ItemListing $listing): ?array
    {
        if ($listing->listing_status === 'Draft') {
            abort(404);
        }
        if ($listing->listing_status === 'Removed') {
            return ['type' => 'removed', 'message' => 'This item is no longer available.'];
        }
        if ((int) $listing->owner_id === (int) auth()->id()) {
            return ['type' => 'own_item', 'message' => 'You cannot request your own item.'];
        }
        if (BorrowerBlacklist::where('owner_id', $listing->owner_id)->where('blocked_user_id', auth()->id())->exists()) {
            return ['type' => 'blocked_by_owner', 'message' => 'This owner is not accepting requests from you.'];
        }
        $hasPending = SharingRequest::where('item_listing_id', $listing->id)
            ->where('requester_id', auth()->id())
            ->where('status', 'Pending')
            ->exists();
        if ($hasPending) {
            return ['type' => 'pending_request', 'message' => 'You already have a pending request for this item.'];
        }
        if ($listing->availability === 'Booked') {
            return ['type' => 'booked', 'message' => 'This item is currently borrowed.'];
        }

        return null;
    }

    private function overlapsAccepted(int $listingId, string $start, string $end, ?int $exceptId = null): bool
    {
        return SharingRequest::where('item_listing_id', $listingId)
            ->where('status', 'Accepted')
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->exists();
    }
}
