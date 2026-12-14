<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\SharingRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SharingRequestIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_incoming_requests_lists_pending_requests_for_the_owner(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $owner = User::factory()->create();
        $nadia = User::factory()->create(['name' => 'Nadia Anisa']);
        $budi = User::factory()->create(['name' => 'Budi Santoso']);
        $pastRequester = User::factory()->create(['name' => 'Past requester']);
        $otherOwner = User::factory()->create();
        $otherRequester = User::factory()->create(['name' => 'Other requester']);
        $bicycle = $this->createListing($owner, 'City bicycle', 20000);
        $textbook = $this->createListing($owner, 'Calculus textbook', 0);
        $otherListing = $this->createListing($otherOwner, 'Other bicycle', 15000);
        $photo = $bicycle->photos()->create(['photo' => 'bicycle photo bytes', 'position' => 0]);

        $this->createRequest($bicycle, $nadia, '2026-12-12', '2026-12-15', 'Pending');
        $this->createRequest($textbook, $budi, '2026-12-14', '2026-12-27', 'Pending');
        $this->createRequest($bicycle, $pastRequester, '2026-12-16', '2026-12-17', 'Accepted');
        $this->createRequest($otherListing, $otherRequester, '2026-12-16', '2026-12-17', 'Pending');

        $response = $this->actingAs($owner)->get(route('requests.index'));

        $response
            ->assertOk()
            ->assertSee('Incoming requests')
            ->assertSee("Open a request to see the borrower's history before you", false)
            ->assertSee('Requester')
            ->assertSee('Item')
            ->assertSee('Period')
            ->assertSee('Total')
            ->assertSee('Nadia Anisa')
            ->assertSee('Budi Santoso')
            ->assertSee('Requested 14 Dec 2026')
            ->assertSee('City bicycle')
            ->assertSee('Calculus textbook')
            ->assertSee('12 Dec - 15 Dec 2026')
            ->assertSee('4 days')
            ->assertSee('Rp 80.000')
            ->assertSee('14 Dec - 27 Dec 2026')
            ->assertSee('14 days')
            ->assertSee('Free')
            ->assertSee(route('photos.show', $photo), false)
            ->assertSee(route('requests.show', SharingRequest::query()->where('requester_id', $nadia->id)->firstOrFail()), false)
            ->assertSee('title="2 pending requests"', false)
            ->assertDontSee('Past requester')
            ->assertDontSee('Other requester');
    }

    public function test_incoming_requests_shows_empty_state_when_only_closed_requests_exist(): void
    {
        $owner = User::factory()->create();
        $pastRequester = User::factory()->create(['name' => 'Past requester']);
        $listing = $this->createListing($owner, 'City bicycle', 20000);
        $this->createRequest(
            $listing,
            $pastRequester,
            '2026-12-12',
            '2026-12-15',
            'Accepted',
        );

        $response = $this->actingAs($owner)->get(route('requests.index'));

        $response
            ->assertOk()
            ->assertSee('No requests waiting for you')
            ->assertSee('When someone asks for one of your items, it shows up here.')
            ->assertSee('Keep your listings available')
            ->assertSee('students can find them.')
            ->assertSee(route('listings.index'), false)
            ->assertSee('Go to My items')
            ->assertDontSee('Past requester')
            ->assertDontSee('Review request');
    }

    private function createListing(User $owner, string $itemName, float $price): ItemListing
    {
        $categoryId = (int) DB::table('categories')->insertGetId([
            'category_name' => 'Category for '.$itemName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $typeName = $price > 0 ? 'Renting' : 'Sharing';
        $listingTypeId = DB::table('listing_types')->where('type_name', $typeName)->value('id');

        if ($listingTypeId === null) {
            $listingTypeId = DB::table('listing_types')->insertGetId([
                'type_name' => $typeName,
                'is_free' => $typeName === 'Sharing',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $listing = new ItemListing([
            'category_id' => $categoryId,
            'listing_type_id' => $listingTypeId,
            'item_name' => $itemName,
            'description' => 'A useful item for students.',
            'condition' => 'Good',
            'price_per_day' => $price,
            'pickup_location' => 'Library lobby',
            'availability' => 'Available',
        ]);
        $listing->owner_id = $owner->id;
        $listing->listing_status = 'Published';
        $listing->save();

        return $listing;
    }

    private function createRequest(
        ItemListing $listing,
        User $requester,
        string $startDate,
        string $endDate,
        string $status,
    ): SharingRequest {
        return SharingRequest::query()->create([
            'requester_id' => $requester->id,
            'item_listing_id' => $listing->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $status,
        ]);
    }
}
