<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ItemListing;
use Illuminate\Http\Request;

class AdminListingController extends Controller
{
    // UI-22 Listing Management: all Item Listings
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = in_array($request->query('status'), ['Published', 'Removed'], true) ? $request->query('status') : null;
        $like = '%'.addcslashes($q, '%_\\').'%';

        $listings = ItemListing::query()
            ->select('item_listings.*')
            ->selectRaw("(select count(*) from transactions t join sharing_requests sr on sr.id = t.sharing_request_id where sr.item_listing_id = item_listings.id and t.status = 'Active') as active_count")
            ->whereIn('listing_status', ['Published', 'Removed'])
            ->when($status, fn ($w) => $w->where('listing_status', $status))
            ->when($q !== '', fn ($w) => $w->where('item_name', 'ilike', $like))
            ->with([
                'category',
                'owner:id,name',
                'photos' => fn ($p) => $p->select('id', 'item_listing_id')->orderBy('id'),
            ])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.listings.index', compact('listings', 'q', 'status'));
    }

    // Remove listings (extends Manage item listings)
    public function remove(ItemListing $listing)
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
