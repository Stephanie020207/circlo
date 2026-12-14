<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\ItemReturn;
use App\Models\Review;
use App\Models\SharingRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SharingRequestShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_request_details_borrower_history_and_decision_actions(): void
    {
        $this->travelTo('2026-12-14 12:00:00');
        $owner = User::factory()->create(['name' => 'Alya Putri']);
        $borrower = User::factory()->create([
            'name' => 'Nadia Anisa',
            'email' => 'nadia@example.test',
        ]);
        $borrower->student_id = '5027221088';
        $borrower->phone_number = '0857-7788-1203';
        $borrower->campus_pickup_point = 'Student Center, east entrance';
        $borrower->member_since = '2025-01-15';
        $borrower->save();
        $listing = $this->createListing($owner);
        $request = $this->createRequest($listing, $borrower, '2026-12-15', '2026-12-16', 'Pending');
        $request->note = 'I need it for a campus presentation.';
        $request->save();
        $this->createBorrowerHistory($listing, $owner, $borrower);

        $response = $this->actingAs($owner)->get(route('requests.show', $request));

        $response
            ->assertOk()
            ->assertSee('Request from Nadia Anisa')
            ->assertSee('City bicycle')
            ->assertSee('Loan timeline')
            ->assertSee('Requested')
            ->assertSee('From 15 Dec')
            ->assertSee('Return sent')
            ->assertSee('Due 16 Dec')
            ->assertSee('Return confirmed')
            ->assertSee('Dates')
            ->assertSee('15 Dec - 16 Dec 2026')
            ->assertSee('2 days')
            ->assertSee('Rp 50.000')
            ->assertSee('I need it for a campus presentation.')
            ->assertSee('5027221088')
            ->assertSee('nadia@example.test')
            ->assertSee('Student Center, east entrance')
            ->assertSee('0857-7788-1203')
            ->assertSee('Member since Jan 2025')
            ->assertSee('Past borrowings')
            ->assertSee('3')
            ->assertSee('Late returns')
            ->assertSee('4.3 / 5')
            ->assertSee('4.7 / 5')
            ->assertSee('3.7 / 5')
            ->assertSee('Communication')
            ->assertSee('Punctuality')
            ->assertSee('Returned condition')
            ->assertSee('Reviews from owners')
            ->assertSee('Good communication.')
            ->assertSee(route('requests.accept', $request), false)
            ->assertSee(route('requests.reject', $request), false)
            ->assertSee(route('blacklist.store', $borrower), false)
            ->assertSee('Accept request')
            ->assertSee('Reject')
            ->assertSee('Block borrower')
            ->assertDontSee('Feedback about the borrower as an owner.');
    }

    public function test_request_detail_shows_empty_borrower_history_when_there_are_no_past_reviews(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create(['name' => 'New borrower']);
        $listing = $this->createListing($owner);
        $request = $this->createRequest($listing, $borrower, '2026-12-15', '2026-12-16', 'Pending');

        $response = $this->actingAs($owner)->get(route('requests.show', $request));

        $response
            ->assertOk()
            ->assertSee('Past borrowings')
            ->assertSee('Late returns')
            ->assertSee('No reviews from owners yet.')
            ->assertSee('—');
    }

    public function test_borrower_history_is_hidden_after_the_owner_decides(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner);
        $request = $this->createRequest($listing, $borrower, '2026-12-15', '2026-12-16', 'Accepted');
        Transaction::query()->create([
            'sharing_request_id' => $request->id,
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-16',
            'status' => 'Active',
            'total_price' => 50000,
        ]);

        $response = $this->actingAs($owner)->get(route('requests.show', $request));

        $response
            ->assertOk()
            ->assertSee('You accepted this request.')
            ->assertDontSee('Borrower history')
            ->assertDontSee('Visible only while you decide on this request.');
    }

    public function test_missing_request_shows_the_request_not_found_page(): void
    {
        $owner = User::factory()->create();

        $response = $this->actingAs($owner)->get(route('requests.show', 999999));

        $response
            ->assertNotFound()
            ->assertSee('This request no longer exists')
            ->assertSee('It may have been removed together with its listing.')
            ->assertSee(route('requests.index'), false)
            ->assertSee('Back to Incoming requests');
    }

    public function test_another_user_cannot_view_request_details(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner);
        $request = $this->createRequest($listing, $borrower, '2026-12-15', '2026-12-16', 'Pending');

        $this->actingAs(User::factory()->create())
            ->get(route('requests.show', $request))
            ->assertForbidden();
    }

    private function createListing(User $owner): ItemListing
    {
        $categoryId = (int) DB::table('categories')->insertGetId([
            'category_name' => 'Category '.$owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $listingTypeId = DB::table('listing_types')->where('type_name', 'Renting')->value('id');

        if ($listingTypeId === null) {
            $listingTypeId = DB::table('listing_types')->insertGetId([
                'type_name' => 'Renting',
                'min_rental_days' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $listing = new ItemListing([
            'category_id' => $categoryId,
            'listing_type_id' => $listingTypeId,
            'item_name' => 'City bicycle',
            'description' => 'A bicycle for campus.',
            'condition' => 'Good',
            'price_per_day' => 25000,
            'pickup_location' => 'TIS Library, main entrance',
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

    private function createBorrowerHistory(ItemListing $listing, User $owner, User $borrower): void
    {
        $ratings = [
            [5, 5, 5, 5],
            [4, 5, 2, 5],
            [4, 4, 4, 4],
        ];

        foreach ($ratings as $index => [$overall, $communication, $punctuality, $condition]) {
            $startDate = now()->subMonths(3 - $index)->toDateString();
            $endDate = now()->subMonths(3 - $index)->addDays(2)->toDateString();
            $pastRequest = $this->createRequest($listing, $borrower, $startDate, $endDate, 'Accepted');
            $transaction = Transaction::query()->create([
                'sharing_request_id' => $pastRequest->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => 'Completed',
                'total_price' => 75000,
                'completed_at' => now(),
            ]);
            ItemReturn::query()->create([
                'transaction_id' => $transaction->id,
                'return_date' => $endDate,
                'status' => 'Confirmed',
                'is_late' => $index === 0,
                'confirmed_at' => now(),
            ]);
            Review::query()->create([
                'transaction_id' => $transaction->id,
                'author_id' => $owner->id,
                'review_type' => 'user',
                'rating' => $overall,
                'review_text' => 'Good communication.',
                'communication_rating' => $communication,
                'punctuality_rating' => $punctuality,
                'returned_condition_rating' => $condition,
                'reviewed_account_id' => $borrower->id,
            ]);
        }

        $borrowerListing = $this->createListing($borrower);
        $ownerSideRequest = $this->createRequest(
            $borrowerListing,
            $owner,
            now()->subDays(10)->toDateString(),
            now()->subDays(8)->toDateString(),
            'Accepted',
        );
        $ownerSideTransaction = Transaction::query()->create([
            'sharing_request_id' => $ownerSideRequest->id,
            'start_date' => $ownerSideRequest->start_date,
            'end_date' => $ownerSideRequest->end_date,
            'status' => 'Completed',
            'total_price' => 75000,
            'completed_at' => now(),
        ]);
        Review::query()->create([
            'transaction_id' => $ownerSideTransaction->id,
            'author_id' => $owner->id,
            'review_type' => 'user',
            'rating' => 1,
            'review_text' => 'Feedback about the borrower as an owner.',
            'communication_rating' => 1,
            'punctuality_rating' => 1,
            'reviewed_account_id' => $borrower->id,
        ]);
    }
}
