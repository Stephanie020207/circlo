<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemListing;
use App\Support\ListingReviewData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminListingController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['Published', 'Removed'], true) ? $request->query('status') : null;
        $like = '%'.mb_strtolower($q).'%';

        $listings = ItemListing::query()
            ->select('item_listings.*')
            ->selectRaw("(select count(*) from transactions t join sharing_requests sr on sr.id = t.sharing_request_id where sr.item_listing_id = item_listings.id and t.status = 'Active') as active_count")
            ->whereIn('listing_status', ['Published', 'Removed'])
            ->when($status, fn ($w) => $w->where('listing_status', $status))
            ->when($q !== '', fn ($query) => $query->where(fn ($listingQuery) => $listingQuery
                ->whereRaw('LOWER(item_name) LIKE ?', [$like])
                ->orWhereHas('owner', fn ($ownerQuery) => $ownerQuery->whereRaw('LOWER(name) LIKE ?', [$like]))))
            ->with([
                'category',
                'owner:id,name',
                'photos' => fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id'),
            ])
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.listings.index', compact('listings', 'q', 'status'));
    }

    public function show(ItemListing $listing, ListingReviewData $listingReviewData): View
    {
        abort_if($listing->listing_status === 'Draft', 404);

        $listing->load([
            'category',
            'listingType',
            'owner:id,name,member_since,created_at',
            'photos' => fn ($photos) => $photos->select('id', 'item_listing_id')->orderBy('id'),
        ]);

        return view('explore.show', [
            'listing' => $listing,
            'isAdmin' => true,
        ] + $listingReviewData->forListing($listing));
    }

    public function remove(ItemListing $listing): RedirectResponse
    {
        abort_if($listing->listing_status === 'Draft', 404);

        if ($listing->listing_status === 'Removed') {
            return back()->with('error', 'This listing has already been removed.');
        }

        $listing->listing_status = 'Removed';
        $listing->save();

        return back()->with('success', '"'.$listing->item_name.'" has been removed.');
    }
}
