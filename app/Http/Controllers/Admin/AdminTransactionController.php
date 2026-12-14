<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AdminTransactionController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $q = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['Active', 'Completed'], true) ? $request->query('status') : null;
        $like = '%'.mb_strtolower($q).'%';
        $dateValidator = Validator::make($request->query(), [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if ($dateValidator->fails()) {
            return redirect()
                ->route('admin.transactions.index', array_filter(
                    ['q' => $q, 'status' => $status],
                    fn ($value) => $value !== null && $value !== '',
                ))
                ->withErrors($dateValidator);
        }

        $filters = $dateValidator->validated();
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;

        if ($from !== null && $to !== null && $to < $from) {
            return redirect()
                ->route('admin.transactions.index', array_filter(
                    ['q' => $q, 'status' => $status],
                    fn ($value) => $value !== null && $value !== '',
                ))
                ->withErrors(['to' => 'The end date must be on or after the start date.']);
        }

        $transactions = Transaction::query()
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($query) => $query->whereHas('sharingRequest', fn ($sharingRequest) => $sharingRequest
                ->where(function ($search) use ($like) {
                    $search->whereHas('itemListing', fn ($listing) => $listing
                        ->whereRaw('LOWER(item_name) LIKE ?', [$like])
                        ->orWhereHas('owner', fn ($owner) => $owner->whereRaw('LOWER(name) LIKE ?', [$like])))
                        ->orWhereHas('requester', fn ($borrower) => $borrower->whereRaw('LOWER(name) LIKE ?', [$like]));
                })))
            ->when($from !== null, fn ($query) => $query->whereDate('end_date', '>=', $from))
            ->when($to !== null, fn ($query) => $query->whereDate('start_date', '<=', $to))
            ->with([
                'itemReturn',
                'sharingRequest.requester:id,name',
                'sharingRequest.itemListing:id,item_name,owner_id',
                'sharingRequest.itemListing.owner:id,name',
            ])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.transactions.index', compact('transactions', 'q', 'status', 'from', 'to'));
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
