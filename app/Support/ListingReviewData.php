<?php

namespace App\Support;

use App\Models\ItemListing;
use App\Models\Review;
use Illuminate\Database\Eloquent\Collection;

class ListingReviewData
{
    /**
     * @return array{ownerReviewStats: Review, itemReviewStats: Review, itemReviews: Collection<int, Review>}
     */
    public function forListing(ItemListing $listing): array
    {
        $ownerReviewStats = Review::query()
            ->where('review_type', 'user')
            ->where('reviewed_account_id', $listing->owner_id)
            ->selectRaw('count(*) as count, avg(rating) as average')
            ->firstOrFail();

        $itemReviewStats = Review::query()
            ->where('review_type', 'item')
            ->where('item_listing_id', $listing->id)
            ->selectRaw('count(*) as count, avg(rating) as average')
            ->firstOrFail();

        $itemReviews = Review::query()
            ->where('review_type', 'item')
            ->where('item_listing_id', $listing->id)
            ->with('author:id,name')
            ->latest()
            ->limit(10)
            ->get();

        return compact('ownerReviewStats', 'itemReviewStats', 'itemReviews');
    }
}
