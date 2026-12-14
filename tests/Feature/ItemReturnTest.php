<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\ItemReturn;
use App\Models\SharingRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_return_timeline_checklist_and_timeliness(): void
    {
        $this->travelTo('2026-12-10 10:00:00');
        $owner = User::factory()->create(['name' => 'Alya Putri']);
        $borrower = User::factory()->create(['name' => 'Rizky Pratama']);
        $listing = $this->createListing($owner, 'Scientific calculator');
        $request = $this->createRequest($listing, $borrower, '2026-12-02', '2026-12-10');
        DB::table('sharing_requests')->where('id', $request->id)->update([
            'created_at' => '2026-11-30 10:00:00',
        ]);
        $transaction = $this->createTransaction($request, '2026-12-02', '2026-12-10');
        $this->createReturn($transaction, '2026-12-09', false);

        $response = $this->actingAs($owner)->get(route('returns.show', $transaction));

        $response
            ->assertOk()
            ->assertSee('Confirm return')
            ->assertSee('Scientific calculator, borrowed by Rizky Pratama')
            ->assertSee('Loan timeline')
            ->assertSee('Requested')
            ->assertSee('30 Nov')
            ->assertSee('Borrowed')
            ->assertSee('2 Dec')
            ->assertSee('Return sent')
            ->assertSee('9 Dec')
            ->assertSee('Return confirmed')
            ->assertSee('Period')
            ->assertSee('2 Dec - 10 Dec 2026')
            ->assertSee('Due date')
            ->assertSee('10 Dec 2026')
            ->assertSee('Returned on')
            ->assertSee('9 Dec 2026')
            ->assertSee('Timeliness')
            ->assertSee('On time')
            ->assertSee('Check before confirming')
            ->assertSee('The item has been returned to me')
            ->assertSee('It is in the agreed condition')
            ->assertSee('name="item_returned"', false)
            ->assertSee('name="agreed_condition"', false)
            ->assertSee(route('returns.confirm', $transaction), false)
            ->assertSee('Confirm return')
            ->assertSee('Report a problem')
            ->assertSee('Missing parts or damage?');
    }

    public function test_owner_sees_the_error_state_when_the_borrower_has_not_returned_the_item(): void
    {
        $this->travelTo('2026-12-05 10:00:00');
        $owner = User::factory()->create();
        $borrower = User::factory()->create(['name' => 'Rizky Pratama']);
        $listing = $this->createListing($owner, 'Scientific calculator');
        $request = $this->createRequest($listing, $borrower, '2026-12-02', '2026-12-10');
        DB::table('sharing_requests')->where('id', $request->id)->update([
            'created_at' => '2026-12-01 10:00:00',
        ]);
        $transaction = $this->createTransaction($request, '2026-12-02', '2026-12-10');

        $response = $this->actingAs($owner)->get(route('returns.show', $transaction));

        $response
            ->assertOk()
            ->assertSee('Confirm return')
            ->assertSee('has not returned this item yet')
            ->assertSee('You can confirm the return after Rizky Pratama marks it as returned.')
            ->assertSee('Due 10 Dec')
            ->assertSee('Not returned yet')
            ->assertSee('Timeliness')
            ->assertDontSee(route('returns.confirm', $transaction), false)
            ->assertDontSee('name="item_returned"', false)
            ->assertDontSee('Check before confirming');
    }

    public function test_confirmation_requires_both_return_checkboxes(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Scientific calculator');
        $request = $this->createRequest($listing, $borrower, '2026-12-02', '2026-12-10');
        $transaction = $this->createTransaction($request, '2026-12-02', '2026-12-10');
        $this->createReturn($transaction, '2026-12-09', false);

        $response = $this->actingAs($owner)
            ->from(route('returns.show', $transaction))
            ->post(route('returns.confirm', $transaction));

        $response
            ->assertRedirect(route('returns.show', $transaction))
            ->assertSessionHasErrors([
                'item_returned' => 'Confirm that the item has been returned to you.',
                'agreed_condition' => 'Confirm that it is in the agreed condition.',
            ]);
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'Active',
        ]);
        $this->assertDatabaseHas('item_returns', [
            'transaction_id' => $transaction->id,
            'status' => 'Awaiting Confirmation',
            'confirmed_at' => null,
        ]);
    }

    public function test_confirmation_completes_the_loan_and_releases_the_listing(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Scientific calculator');
        $listing->availability = 'Booked';
        $listing->save();
        $request = $this->createRequest($listing, $borrower, '2026-12-02', '2026-12-10');
        $transaction = $this->createTransaction($request, '2026-12-02', '2026-12-10');
        $this->createReturn($transaction, '2026-12-09', false);

        $response = $this->actingAs($owner)->post(route('returns.confirm', $transaction), [
            'item_returned' => 'yes',
            'agreed_condition' => 'yes',
        ]);

        $response
            ->assertRedirect(route('transactions.index', ['tab' => 'completed']))
            ->assertSessionHas('success', 'Return confirmed. The transaction is completed and the item is available again.');
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'Completed',
        ]);
        $this->assertDatabaseHas('item_returns', [
            'transaction_id' => $transaction->id,
            'status' => 'Confirmed',
        ]);
        $this->assertNotNull(DB::table('item_returns')->where('transaction_id', $transaction->id)->value('confirmed_at'));
        $this->assertDatabaseHas('item_listings', [
            'id' => $listing->id,
            'availability' => 'Available',
        ]);
    }

    public function test_owner_sees_the_confirmation_error_page_if_return_disappears_before_submission(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Scientific calculator');
        $request = $this->createRequest($listing, $borrower, '2026-12-02', '2026-12-10');
        $transaction = $this->createTransaction($request, '2026-12-02', '2026-12-10');

        $response = $this->actingAs($owner)->post(route('returns.confirm', $transaction), [
            'item_returned' => 'yes',
            'agreed_condition' => 'yes',
        ]);

        $response
            ->assertRedirect(route('returns.show', $transaction))
            ->assertSessionHas('error', 'The borrower has not marked this item as returned yet.');
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'Active',
        ]);
    }

    public function test_borrower_cannot_confirm_their_own_return(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Scientific calculator');
        $request = $this->createRequest($listing, $borrower, '2026-12-02', '2026-12-10');
        $transaction = $this->createTransaction($request, '2026-12-02', '2026-12-10');
        $this->createReturn($transaction, '2026-12-09', false);

        $this->actingAs($borrower)
            ->post(route('returns.confirm', $transaction), [
                'item_returned' => 'yes',
                'agreed_condition' => 'yes',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'Active',
        ]);
    }

    private function createListing(User $owner, string $itemName): ItemListing
    {
        $categoryId = (int) DB::table('categories')->insertGetId([
            'category_name' => 'Category '.$itemName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $listingTypeId = DB::table('listing_types')->where('type_name', 'Sharing')->value('id');

        if ($listingTypeId === null) {
            $listingTypeId = DB::table('listing_types')->insertGetId([
                'type_name' => 'Sharing',
                'is_free' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $listing = new ItemListing([
            'category_id' => $categoryId,
            'listing_type_id' => $listingTypeId,
            'item_name' => $itemName,
            'description' => 'An item for a return test.',
            'condition' => 'Good',
            'price_per_day' => 0,
            'pickup_location' => 'ITS Library, main entrance',
            'availability' => 'Booked',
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
    ): SharingRequest {
        return SharingRequest::query()->create([
            'requester_id' => $requester->id,
            'item_listing_id' => $listing->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'Accepted',
        ]);
    }

    private function createTransaction(
        SharingRequest $request,
        string $startDate,
        string $endDate,
    ): Transaction {
        return Transaction::query()->create([
            'sharing_request_id' => $request->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'Active',
            'total_price' => 0,
        ]);
    }

    private function createReturn(Transaction $transaction, string $returnDate, bool $isLate): ItemReturn
    {
        return ItemReturn::query()->create([
            'transaction_id' => $transaction->id,
            'return_date' => $returnDate,
            'status' => 'Awaiting Confirmation',
            'is_late' => $isLate,
            'confirmed_at' => null,
        ]);
    }
}
