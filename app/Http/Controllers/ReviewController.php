<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    // UI-16 Rating & Review Page
    public function create(Transaction $transaction): View|RedirectResponse
    {
        ['sr' => $sr, 'listing' => $listing, 'isBorrower' => $isBorrower, 'other' => $other] = $this->prepare($transaction);

        if ($transaction->status !== 'Completed') {
            return redirect()->route('transactions.show', $transaction)
                ->with('error', 'Reviews are only available after the item has been returned.');
        }

        $allowed = $isBorrower ? ['item', 'user'] : ['user'];
        $mine = Review::where('transaction_id', $transaction->id)
            ->where('author_id', auth()->id())
            ->get()
            ->keyBy('review_type');
        $first = collect($allowed)->first(fn ($type) => ! $mine->has($type));

        return view('reviews.create', compact('transaction', 'sr', 'listing', 'isBorrower', 'other', 'allowed', 'mine', 'first'));
    }

    // Saves an Item Review or a User Review linked to the transaction
    public function store(Request $request, Transaction $transaction): RedirectResponse
    {
        ['listing' => $listing, 'isBorrower' => $isBorrower, 'other' => $other] = $this->prepare($transaction);

        if ($transaction->status !== 'Completed') {
            return redirect()->route('transactions.show', $transaction)
                ->with('error', 'Reviews are only available after the item has been returned.');
        }

        $allowed = $isBorrower ? ['item', 'user'] : ['user'];
        $type = $request->input('type');

        $data = $request->validate([
            'type' => ['required', Rule::in($allowed)],
            'rating' => ['required', 'integer', 'between:1,5'],
            'review_text' => ['nullable', 'string', 'max:1000'],
            'item_condition_rating' => [
                Rule::requiredIf($type === 'item'),
                'nullable',
                'integer',
                'between:1,5',
            ],
            'communication_rating' => [
                Rule::requiredIf($type === 'user'),
                'nullable',
                'integer',
                'between:1,5',
            ],
            'punctuality_rating' => [
                Rule::requiredIf($type === 'user'),
                'nullable',
                'integer',
                'between:1,5',
            ],
            'returned_condition_rating' => [
                Rule::requiredIf(! $isBorrower && $type === 'user'),
                'nullable',
                'integer',
                'between:1,5',
            ],
        ], [
            'type.required' => 'Please choose what you want to review.',
            'type.in' => 'You cannot write this kind of review for this transaction.',
            'rating.required' => 'Please select a star rating before submitting.',
            'rating.between' => 'The rating must be between 1 and 5 stars.',
            'review_text.max' => 'The review can be at most 1000 characters.',
            'item_condition_rating.required' => 'Please rate the item condition.',
            'communication_rating.required' => 'Please rate communication.',
            'punctuality_rating.required' => 'Please rate punctuality.',
            'returned_condition_rating.required' => 'Please rate the condition of the returned item.',
        ]);

        $exists = Review::where('transaction_id', $transaction->id)
            ->where('author_id', auth()->id())
            ->where('review_type', $data['type'])
            ->exists();

        if ($exists) {
            return redirect()->route('reviews.create', $transaction)
                ->with('error', 'You have already reviewed this for this transaction.');
        }

        $review = new Review;
        $review->transaction_id = $transaction->id;
        $review->author_id = auth()->id();
        $review->review_type = $data['type'];
        $review->rating = (int) $data['rating'];
        $review->review_text = $data['review_text'] ?? null;

        if ($data['type'] === 'item') {
            $review->item_listing_id = $listing->id;
            $review->item_condition_rating = $data['item_condition_rating'] ?? null;
        } else {
            $review->reviewed_account_id = $other->id;
            $review->communication_rating = $data['communication_rating'] ?? null;
            $review->punctuality_rating = $data['punctuality_rating'] ?? null;

            // only the lender rates the condition of the item when it came back
            if (! $isBorrower) {
                $review->returned_condition_rating = $data['returned_condition_rating'] ?? null;
            }
        }

        try {
            $review->save();
        } catch (UniqueConstraintViolationException $e) {
            return redirect()->route('reviews.create', $transaction)
                ->with('error', 'You have already reviewed this for this transaction.');
        }

        return redirect()->route('transactions.index', ['tab' => 'completed'])
            ->with('success', 'Thank you! Your review has been saved.');
    }

    // Loads the transaction parties and makes sure the current user took part in it
    private function prepare(Transaction $transaction): array
    {
        $transaction->load([
            'sharingRequest.requester:id,name',
            'sharingRequest.itemListing.owner:id,name',
            'sharingRequest.itemListing.photos' => fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id'),
        ]);

        $sr = $transaction->sharingRequest;
        $listing = $sr->itemListing;
        $uid = (int) auth()->id();
        $isBorrower = (int) $sr->requester_id === $uid;
        $isOwner = (int) $listing->owner_id === $uid;
        abort_unless($isBorrower || $isOwner, 403);

        return [
            'sr' => $sr,
            'listing' => $listing,
            'isBorrower' => $isBorrower,
            'other' => $isBorrower ? $listing->owner : $sr->requester,
        ];
    }
}
