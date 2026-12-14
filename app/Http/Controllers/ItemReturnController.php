<?php

namespace App\Http\Controllers;

use App\Models\ItemListing;
use App\Models\ItemReturn;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemReturnController extends Controller
{
    // UI-15 Return Confirmation (owner only)
    public function show(Transaction $transaction): View
    {
        $transaction->load([
            'itemReturn',
            'sharingRequest.requester:id,name',
            'sharingRequest.itemListing.owner:id,name',
            'sharingRequest.itemListing.photos' => fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id'),
        ]);

        $sr = $transaction->sharingRequest;
        $listing = $sr->itemListing;
        abort_unless((int) $listing->owner_id === (int) auth()->id(), 403);

        return view('returns.show', [
            'transaction' => $transaction,
            'sr' => $sr,
            'listing' => $listing,
            'itemReturn' => $transaction->itemReturn,
        ]);
    }

    // Borrower presses "Return Item" on UI-14: creates the Item Return (Awaiting Confirmation)
    public function store(Transaction $transaction): RedirectResponse
    {
        $transaction->load('sharingRequest');
        abort_unless((int) $transaction->sharingRequest->requester_id === (int) auth()->id(), 403);

        $error = DB::transaction(function () use ($transaction) {
            $t = Transaction::whereKey($transaction->id)->lockForUpdate()->first();

            if ($t->status !== 'Active') {
                return 'This transaction is not active anymore.';
            }
            if (ItemReturn::where('transaction_id', $t->id)->exists()) {
                return 'This item has already been marked as returned.';
            }

            $return = new ItemReturn;
            $return->transaction_id = $t->id;
            $return->return_date = today();
            $return->status = 'Awaiting Confirmation';
            $return->is_late = today()->gt($t->end_date); // late return is recorded, not blocked
            $return->confirmed_at = null;
            $return->save();

            return null;
        });

        if ($error) {
            return redirect()->route('transactions.show', $transaction)->with('error', $error);
        }

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Return recorded. The owner needs to confirm that they received the item.');
    }

    // Owner presses "Confirm Return" on UI-15
    public function confirm(Request $request, Transaction $transaction): RedirectResponse
    {
        $transaction->load(['itemReturn', 'sharingRequest.itemListing']);
        $listingId = $transaction->sharingRequest->itemListing->id;
        abort_unless((int) $transaction->sharingRequest->itemListing->owner_id === (int) auth()->id(), 403);

        if (! $transaction->itemReturn) {
            return redirect()->route('returns.show', $transaction)
                ->with('error', 'The borrower has not marked this item as returned yet.');
        }

        if ($transaction->status === 'Completed' || $transaction->itemReturn->status === 'Confirmed') {
            return redirect()->route('returns.show', $transaction)
                ->with('error', 'This return has already been confirmed.');
        }

        $request->validate([
            'item_returned' => ['accepted'],
            'agreed_condition' => ['accepted'],
        ], [
            'item_returned.accepted' => 'Confirm that the item has been returned to you.',
            'agreed_condition.accepted' => 'Confirm that it is in the agreed condition.',
        ]);

        $error = DB::transaction(function () use ($transaction, $listingId) {
            $t = Transaction::whereKey($transaction->id)->lockForUpdate()->first();
            $return = ItemReturn::where('transaction_id', $t->id)->lockForUpdate()->first();
            $listing = ItemListing::whereKey($listingId)->lockForUpdate()->first();

            if (! $return) {
                return 'The borrower has not marked this item as returned yet.';
            }
            if ($return->status === 'Confirmed' || $t->status === 'Completed') {
                return 'This return has already been confirmed.';
            }

            $return->status = 'Confirmed';
            $return->confirmed_at = now();
            $return->save();

            $t->status = 'Completed';
            $t->completed_at = now();
            $t->save();

            // the item can be requested again
            $listing->availability = 'Available';
            $listing->save();

            return null;
        });

        if ($error) {
            return redirect()->route('returns.show', $transaction)->with('error', $error);
        }

        return redirect()->route('transactions.index', ['tab' => 'completed'])
            ->with('success', 'Return confirmed. The transaction is completed and the item is available again.');
    }
}
