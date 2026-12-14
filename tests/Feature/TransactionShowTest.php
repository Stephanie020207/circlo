<?php

namespace Tests\Feature;

use App\Models\BorrowerBlacklist;
use App\Models\ItemListing;
use App\Models\ItemReturn;
use App\Models\SharingRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TransactionShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_return_confirmation_timeline_contact_and_actions(): void
    {
        $this->travelTo('2026-12-14 10:00:00');
        $owner = User::factory()->create(['name' => 'Alya Putri']);
        $borrower = User::factory()->create([
            'name' => 'Rizky Pratama',
            'email' => 'rizky.pratama@example.test',
        ]);
        $borrower->phone_number = '0821-4455-6677';
        $borrower->member_since = '2025-03-01';
        $borrower->save();
        $listing = $this->createListing($owner, 'Scientific calculator', 'Sharing', 0);
        $request = $this->createRequest($listing, $borrower, '2026-12-02', '2026-12-10', 'Accepted');
        DB::table('sharing_requests')->where('id', $request->id)->update([
            'created_at' => '2026-11-30 10:00:00',
        ]);
        $transaction = $this->createTransaction($request, 'Active', '2026-12-02', '2026-12-10', 0);
        ItemReturn::query()->create([
            'transaction_id' => $transaction->id,
            'return_date' => '2026-12-09',
            'status' => 'Awaiting Confirmation',
            'is_late' => false,
        ]);

        $response = $this->actingAs($owner)->get(route('transactions.show', $transaction));

        $response
            ->assertOk()
            ->assertSee('Scientific calculator')
            ->assertSee('You are lending to Rizky Pratama')
            ->assertSee('Active')
            ->assertSee('Awaiting confirmation')
            ->assertSee('marked this as returned on')
            ->assertSee('9 Dec 2026')
            ->assertSee('Check and confirm the return')
            ->assertSee('Loan timeline')
            ->assertSee('Requested')
            ->assertSee('30 Nov')
            ->assertSee('Borrowed')
            ->assertSee('2 Dec')
            ->assertSee('Return sent')
            ->assertSee('Return confirmed')
            ->assertSee('Borrower')
            ->assertSee('Member since Mar 2025')
            ->assertSee('0821-4455-6677')
            ->assertSee('rizky.pratama@example.test')
            ->assertSee('Sharing')
            ->assertSee('ITS Library, main entrance')
            ->assertSee('Returned')
            ->assertSee('Awaiting confirmation, returned 9 Dec 2026')
            ->assertSee('Transaction ID')
            ->assertSee('TX-0001')
            ->assertSee(route('returns.show', $transaction), false)
            ->assertSee(route('blacklist.store', $borrower), false)
            ->assertSee('Block borrower')
            ->assertSee('Report borrower')
            ->assertSee('Reporting is not available yet');
    }

    public function test_owner_sees_unblock_action_when_borrower_is_already_blocked(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Campus umbrella', 'Sharing', 0);
        $request = $this->createRequest($listing, $borrower, '2026-12-15', '2026-12-16', 'Accepted');
        $transaction = $this->createTransaction($request, 'Active', '2026-12-15', '2026-12-16', 0);
        BorrowerBlacklist::query()->create([
            'owner_id' => $owner->id,
            'blocked_user_id' => $borrower->id,
            'reason' => null,
        ]);

        $response = $this->actingAs($owner)->get(route('transactions.show', $transaction));

        $response
            ->assertOk()
            ->assertSee(route('blacklist.destroy', $borrower), false)
            ->assertSee('Unblock borrower')
            ->assertDontSee('Block borrower');
    }

    public function test_borrower_can_still_return_an_overdue_item(): void
    {
        $this->travelTo('2026-12-10 10:00:00');
        $borrower = User::factory()->create(['name' => 'Alya Putri']);
        $owner = User::factory()->create([
            'name' => 'Nadia Anisa',
            'email' => 'nadia.anisa@example.test',
        ]);
        $owner->phone_number = '0857-7788-1203';
        $owner->member_since = '2025-01-01';
        $owner->save();
        $listing = $this->createListing($owner, 'Canon EOS R50 camera', 'Renting', 75000);
        $listing->pickup_location = 'Student Center, east entrance';
        $listing->save();
        $request = $this->createRequest($listing, $borrower, '2026-12-01', '2026-12-07', 'Accepted');
        DB::table('sharing_requests')->where('id', $request->id)->update([
            'created_at' => '2026-11-27 10:00:00',
        ]);
        $transaction = $this->createTransaction($request, 'Active', '2026-12-01', '2026-12-07', 525000);

        $response = $this->actingAs($borrower)->get(route('transactions.show', $transaction));

        $response
            ->assertOk()
            ->assertSee('You are borrowing from Nadia Anisa')
            ->assertSee('Overdue')
            ->assertSee('This loan is 3 days overdue')
            ->assertSee('It was due on 7 Dec 2026.')
            ->assertSee('You can still return it; it will be recorded as Late.')
            ->assertSee('Loan timeline')
            ->assertSee('27 Nov')
            ->assertSee('Borrowed')
            ->assertSee('Overdue 3d')
            ->assertSee('Due 7 Dec')
            ->assertSee('Owner')
            ->assertSee('Member since Jan 2025')
            ->assertSee('0857-7788-1203')
            ->assertSee('nadia.anisa@example.test')
            ->assertSee('Student Center, east entrance')
            ->assertSee('Overdue by 3 days')
            ->assertSee('Not returned yet')
            ->assertSee('Rp 525.000')
            ->assertSee(route('returns.store', $transaction), false)
            ->assertSee('Return item')
            ->assertSee('Report owner');
    }

    public function test_completed_transaction_shows_review_action_and_confirmed_timeline(): void
    {
        $borrower = User::factory()->create();
        $owner = User::factory()->create();
        $listing = $this->createListing($owner, 'City bicycle', 'Renting', 20000);
        $request = $this->createRequest($listing, $borrower, '2026-11-10', '2026-11-13', 'Accepted');
        $transaction = $this->createTransaction($request, 'Completed', '2026-11-10', '2026-11-13', 80000);
        ItemReturn::query()->create([
            'transaction_id' => $transaction->id,
            'return_date' => '2026-11-13',
            'status' => 'Confirmed',
            'is_late' => false,
            'confirmed_at' => '2026-11-13 12:00:00',
        ]);

        $response = $this->actingAs($borrower)->get(route('transactions.show', $transaction));

        $response
            ->assertOk()
            ->assertSee('City bicycle')
            ->assertSee('Completed')
            ->assertSee('Return confirmed')
            ->assertSee('13 Nov')
            ->assertSee('Confirmed, returned 13 Nov 2026')
            ->assertSee(route('reviews.create', $transaction), false)
            ->assertSee('Rate and review');
    }

    public function test_another_user_cannot_view_transaction_details(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Campus umbrella', 'Sharing', 0);
        $request = $this->createRequest($listing, $borrower, '2026-12-15', '2026-12-16', 'Accepted');
        $transaction = $this->createTransaction($request, 'Active', '2026-12-15', '2026-12-16', 0);

        $this->actingAs(User::factory()->create())
            ->get(route('transactions.show', $transaction))
            ->assertForbidden();
    }

    private function createListing(User $owner, string $itemName, string $typeName, float $price): ItemListing
    {
        $categoryId = (int) DB::table('categories')->insertGetId([
            'category_name' => 'Category '.$itemName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $listingTypeId = DB::table('listing_types')->where('type_name', $typeName)->value('id');

        if ($listingTypeId === null) {
            $listingTypeId = DB::table('listing_types')->insertGetId([
                'type_name' => $typeName,
                'is_free' => $price === 0.0,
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
            'pickup_location' => 'ITS Library, main entrance',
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
}
