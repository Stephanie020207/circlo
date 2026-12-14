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

class TransactionIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_tab_shows_open_requests_and_separates_rejected_and_cancelled_requests(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $borrower = User::factory()->create(['name' => 'Alya Putri']);
        $owner = User::factory()->create(['name' => 'Rizky Pratama']);
        $incomingBorrower = User::factory()->create();
        $pendingListing = $this->createListing($owner, 'Camping tent, 4 person', 15000);
        $rejectedListing = $this->createListing($owner, 'Badminton rackets, pair', 0);
        $cancelledListing = $this->createListing($owner, 'Formal blazer', 25000);
        $incomingListing = $this->createListing($borrower, 'Bicycle pump', 5000);
        $pendingRequest = $this->createRequest(
            $pendingListing,
            $borrower,
            '2026-12-18',
            '2026-12-21',
            'Pending',
        );
        $rejectedRequest = $this->createRequest(
            $rejectedListing,
            $borrower,
            '2026-12-05',
            '2026-12-06',
            'Rejected',
        );
        $rejectedRequest->rejection_reason = 'Try again after the club tournament.';
        $rejectedRequest->save();
        $this->createRequest($cancelledListing, $borrower, '2026-12-15', '2026-12-15', 'Cancelled');
        $this->createRequest($incomingListing, $incomingBorrower, '2026-12-18', '2026-12-19', 'Pending');

        $response = $this->actingAs($borrower)->get(route('transactions.index', ['tab' => 'pending']));

        $response
            ->assertOk()
            ->assertSee('My transactions')
            ->assertSee('Your own requests and every loan where you are borrowing or lending.')
            ->assertSee('1 request')
            ->assertSee(route('requests.index'), false)
            ->assertSee('Pending')
            ->assertSee('Active')
            ->assertSee('Completed')
            ->assertSee('Camping tent, 4 person')
            ->assertSee('Borrowing from Rizky Pratama')
            ->assertSee('18 Dec - 21 Dec 2026')
            ->assertSee('4 days')
            ->assertSee('Rp 60.000')
            ->assertSee(route('requests.cancel', $pendingRequest), false)
            ->assertSee('Cancel request')
            ->assertSee('Rejected and cancelled')
            ->assertSee('Badminton rackets, pair')
            ->assertSee('Formal blazer')
            ->assertSee('Rejected')
            ->assertSee('Cancelled')
            ->assertSee('Reason from Rizky Pratama:')
            ->assertSee('Try again after the club tournament.')
            ->assertDontSee('Bicycle pump');
    }

    public function test_pending_empty_state_explains_requests_and_links_to_explore(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('transactions.index', ['tab' => 'pending']));

        $response
            ->assertOk()
            ->assertSee('No pending requests')
            ->assertSee('not a transaction yet.')
            ->assertSee(route('explore.index'), false)
            ->assertSee('Explore items');
    }

    public function test_active_empty_state_explains_when_a_loan_appears(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('transactions.index', ['tab' => 'active']));

        $response
            ->assertOk()
            ->assertSee('No active loans')
            ->assertSee('until the return is confirmed.')
            ->assertSee('Explore items');
    }

    public function test_completed_empty_state_explains_return_confirmation_and_reviews(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('transactions.index', ['tab' => 'completed']));

        $response
            ->assertOk()
            ->assertSee('No completed loans yet')
            ->assertSee('once the owner confirms the item came back.')
            ->assertSee('You can then leave a review.');
    }

    public function test_active_borrower_can_mark_the_item_returned_and_sees_due_status(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $borrower = User::factory()->create();
        $owner = User::factory()->create(['name' => 'Budi Santoso']);
        $listing = $this->createListing($owner, 'MacBook Air M1');
        $request = $this->createRequest($listing, $borrower, '2026-12-08', '2026-12-17', 'Accepted');
        $transaction = $this->createTransaction($request, 'Active', '2026-12-08', '2026-12-17', 90000);
        $overdueListing = $this->createListing($owner, 'Canon EOS R50 camera');
        $overdueRequest = $this->createRequest($overdueListing, $borrower, '2026-12-01', '2026-12-11', 'Accepted');
        $this->createTransaction($overdueRequest, 'Active', '2026-12-01', '2026-12-11', 275000);

        $response = $this->actingAs($borrower)->get(route('transactions.index', ['tab' => 'active']));

        $response
            ->assertOk()
            ->assertSee('MacBook Air M1')
            ->assertSee('Canon EOS R50 camera')
            ->assertSee('Borrowing from Budi Santoso')
            ->assertSee('Due in 3 days')
            ->assertSee('Overdue by 3 days')
            ->assertSee(route('returns.store', $transaction), false)
            ->assertSee('Return item')
            ->assertSee(route('transactions.show', $transaction), false);
    }

    public function test_active_lender_can_confirm_a_return_marked_by_the_borrower(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create(['name' => 'Rizky Pratama']);
        $listing = $this->createListing($owner, 'Scientific calculator', 0);
        $request = $this->createRequest($listing, $borrower, '2026-12-02', '2026-12-10', 'Accepted');
        $transaction = $this->createTransaction($request, 'Active', '2026-12-02', '2026-12-10', 0);
        $this->createReturn($transaction, false);

        $response = $this->actingAs($owner)->get(route('transactions.index', ['tab' => 'active']));

        $response
            ->assertOk()
            ->assertSee('Lending to Rizky Pratama')
            ->assertSee('Awaiting confirmation')
            ->assertSee('Return sent')
            ->assertSee(route('returns.show', $transaction), false)
            ->assertSee('Confirm return');
    }

    public function test_completed_tab_shows_late_status_and_review_action(): void
    {
        $borrower = User::factory()->create();
        $owner = User::factory()->create(['name' => 'Budi Santoso']);
        $listing = $this->createListing($owner, 'City bicycle', 20000);
        $request = $this->createRequest($listing, $borrower, '2026-11-10', '2026-11-13', 'Accepted');
        $transaction = $this->createTransaction($request, 'Completed', '2026-11-10', '2026-11-13', 80000);
        $this->createReturn($transaction, true);

        $response = $this->actingAs($borrower)->get(route('transactions.index', ['tab' => 'completed']));

        $response
            ->assertOk()
            ->assertSee('City bicycle')
            ->assertSee('Borrowing')
            ->assertSee('from Budi Santoso')
            ->assertSee('10 Nov - 13 Nov 2026')
            ->assertSee('Rp 80.000')
            ->assertSee('Confirmed')
            ->assertSee('Late')
            ->assertSee(route('reviews.create', $transaction), false)
            ->assertSee('Rate and review')
            ->assertSee(route('transactions.show', $transaction), false);
    }

    public function test_completed_tab_hides_review_action_after_the_user_has_reviewed_both_subjects(): void
    {
        $borrower = User::factory()->create();
        $owner = User::factory()->create();
        $listing = $this->createListing($owner, 'City bicycle', 20000);
        $request = $this->createRequest($listing, $borrower, '2026-11-10', '2026-11-13', 'Accepted');
        $transaction = $this->createTransaction($request, 'Completed', '2026-11-10', '2026-11-13', 80000);
        $this->createReturn($transaction, false);
        Review::query()->create([
            'transaction_id' => $transaction->id,
            'author_id' => $borrower->id,
            'review_type' => 'item',
            'rating' => 5,
            'item_listing_id' => $listing->id,
        ]);
        Review::query()->create([
            'transaction_id' => $transaction->id,
            'author_id' => $borrower->id,
            'review_type' => 'user',
            'rating' => 5,
            'reviewed_account_id' => $owner->id,
        ]);

        $response = $this->actingAs($borrower)->get(route('transactions.index', ['tab' => 'completed']));

        $response
            ->assertOk()
            ->assertSee('City bicycle')
            ->assertDontSee('Rate and review');
    }

    private function createListing(
        User $owner,
        string $itemName,
        float $price = 25000,
        ?string $typeName = null,
    ): ItemListing {
        $typeName ??= $price > 0 ? 'Renting' : 'Sharing';

        $categoryId = (int) DB::table('categories')->insertGetId([
            'category_name' => 'Category '.$itemName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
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
            'description' => 'An item for a feature test.',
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

    private function createTransaction(
        SharingRequest $request,
        string $status,
        string $startDate,
        string $endDate,
        float $totalPrice,
    ): Transaction {
        return Transaction::query()->create([
            'sharing_request_id' => $request->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $status,
            'total_price' => $totalPrice,
            'completed_at' => $status === 'Completed' ? now() : null,
        ]);
    }

    private function createReturn(Transaction $transaction, bool $isLate): ItemReturn
    {
        return ItemReturn::query()->create([
            'transaction_id' => $transaction->id,
            'return_date' => $transaction->end_date,
            'status' => $transaction->status === 'Completed' ? 'Confirmed' : 'Awaiting Confirmation',
            'is_late' => $isLate,
            'confirmed_at' => $transaction->status === 'Completed' ? now() : null,
        ]);
    }
}
