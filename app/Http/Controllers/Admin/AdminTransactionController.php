<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class AdminTransactionController extends Controller
{
    // UI-24 Transaction Monitoring (read-only)
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['Active', 'Completed'], true) ? $request->query('status') : null;
        $like = '%' . addcslashes($q, '%_\\') . '%';

        $transactions = Transaction::query()
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->whereHas('sharingRequest', function ($sr) use ($like) {
                $sr->where(function ($x) use ($like) {
                    $x->whereHas('itemListing', fn ($l) => $l->where('item_name', 'ilike', $like)
                            ->orWhereHas('owner', fn ($o) => $o->where('name', 'ilike', $like)))
                      ->orWhereHas('requester', fn ($r) => $r->where('name', 'ilike', $like));
                });
            }))
            ->with([
                'itemReturn',
                'sharingRequest.requester:id,name',
                'sharingRequest.itemListing:id,item_name,owner_id',
                'sharingRequest.itemListing.owner:id,name',
            ])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.transactions.index', compact('transactions', 'q', 'status'));
    }

    public function show(Transaction $transaction)
    {
        $transaction->load([
            'itemReturn',
            'sharingRequest.requester:id,name,email',
            'sharingRequest.itemListing.owner:id,name,email',
            'sharingRequest.itemListing.category',
        ]);

        return view('admin.transactions.show', compact('transaction'));
    }
}
