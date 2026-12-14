<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\SharingRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrower_sees_item_and_owner_review_options_with_their_rating_fields(): void
    {
        $borrower = User::factory()->create(['name' => 'Alya Putri']);
        $owner = User::factory()->create(['name' => 'Budi Santoso']);
        $transaction = $this->createTransaction($borrower, $owner, 'Physics textbook');

        $response = $this->actingAs($borrower)->get(route('reviews.create', $transaction));

        $response
            ->assertOk()
            ->assertSee('Rate and review')
            ->assertSee('Your review helps other students choose what to borrow and from whom.')
            ->assertSee('Physics textbook')
            ->assertSee('Review the item')
            ->assertSee('Review the owner')
            ->assertSee('How was Physics textbook?')
            ->assertSee('Overall')
            ->assertSee('Item condition')
            ->assertSee('Communication')
            ->assertSee('Punctuality')
            ->assertSee('Your review')
            ->assertSee('Optional')
            ->assertSee('What went well, and anything the next person should know.')
            ->assertSee('id="review-form"', false)
            ->assertSee('form="review-form"', false)
            ->assertSee('name="rating"', false)
            ->assertSee('name="item_condition_rating"', false)
            ->assertSee('name="communication_rating"', false)
            ->assertSee('name="punctuality_rating"', false)
            ->assertDontSee('Condition of the returned item');
    }

    public function test_owner_sees_borrower_history_context_and_returned_item_rating(): void
    {
        $borrower = User::factory()->create(['name' => 'Budi Santoso']);
        $owner = User::factory()->create(['name' => 'Alya Putri']);
        $transaction = $this->createTransaction($borrower, $owner, 'City bicycle');

        $response = $this->actingAs($owner)->get(route('reviews.create', $transaction));

        $response
            ->assertOk()
            ->assertSee("Your review appears in Budi Santoso's borrower history for future owners.")
            ->assertSee('How was Budi Santoso as a borrower?')
            ->assertSee('Overall')
            ->assertSee('Communication')
            ->assertSee('Punctuality')
            ->assertSee('Condition of the returned item')
            ->assertDontSee('Review the item')
            ->assertDontSee('Review the owner')
            ->assertSee('name="returned_condition_rating"', false);
    }

    public function test_borrower_can_submit_an_item_review(): void
    {
        $borrower = User::factory()->create();
        $owner = User::factory()->create();
        $transaction = $this->createTransaction($borrower, $owner, 'Physics textbook');

        $response = $this->actingAs($borrower)->post(route('reviews.store', $transaction), [
            'type' => 'item',
            'rating' => 5,
            'item_condition_rating' => 4,
            'review_text' => 'The pages were in great condition.',
        ]);

        $response
            ->assertRedirect(route('transactions.index', ['tab' => 'completed']))
            ->assertSessionHas('success', 'Thank you! Your review has been saved.');
        $this->assertDatabaseHas('reviews', [
            'transaction_id' => $transaction->id,
            'author_id' => $borrower->id,
            'review_type' => 'item',
            'rating' => 5,
            'item_condition_rating' => 4,
            'review_text' => 'The pages were in great condition.',
            'item_listing_id' => $transaction->sharingRequest->item_listing_id,
            'reviewed_account_id' => null,
        ]);
    }

    public function test_borrower_can_submit_an_owner_review(): void
    {
        $borrower = User::factory()->create();
        $owner = User::factory()->create();
        $transaction = $this->createTransaction($borrower, $owner, 'Physics textbook');

        $response = $this->actingAs($borrower)->post(route('reviews.store', $transaction), [
            'type' => 'user',
            'rating' => 4,
            'communication_rating' => 5,
            'punctuality_rating' => 4,
        ]);

        $response->assertRedirect(route('transactions.index', ['tab' => 'completed']));
        $this->assertDatabaseHas('reviews', [
            'transaction_id' => $transaction->id,
            'author_id' => $borrower->id,
            'review_type' => 'user',
            'rating' => 4,
            'communication_rating' => 5,
            'punctuality_rating' => 4,
            'returned_condition_rating' => null,
            'reviewed_account_id' => $owner->id,
            'item_listing_id' => null,
        ]);
    }

    public function test_owner_can_submit_a_borrower_review_with_returned_condition_rating(): void
    {
        $borrower = User::factory()->create();
        $owner = User::factory()->create();
        $transaction = $this->createTransaction($borrower, $owner, 'City bicycle');

        $response = $this->actingAs($owner)->post(route('reviews.store', $transaction), [
            'type' => 'user',
            'rating' => 5,
            'communication_rating' => 4,
            'punctuality_rating' => 5,
            'returned_condition_rating' => 3,
        ]);

        $response->assertRedirect(route('transactions.index', ['tab' => 'completed']));
        $this->assertDatabaseHas('reviews', [
            'transaction_id' => $transaction->id,
            'author_id' => $owner->id,
            'review_type' => 'user',
            'rating' => 5,
            'communication_rating' => 4,
            'punctuality_rating' => 5,
            'returned_condition_rating' => 3,
            'reviewed_account_id' => $borrower->id,
            'item_listing_id' => null,
        ]);
    }

    public function test_item_review_requires_an_item_condition_rating(): void
    {
        $borrower = User::factory()->create();
        $owner = User::factory()->create();
        $transaction = $this->createTransaction($borrower, $owner, 'Physics textbook');

        $response = $this->actingAs($borrower)
            ->from(route('reviews.create', $transaction))
            ->post(route('reviews.store', $transaction), [
                'type' => 'item',
                'rating' => 5,
            ]);

        $response
            ->assertRedirect(route('reviews.create', $transaction))
            ->assertSessionHasErrors([
                'item_condition_rating' => 'Please rate the item condition.',
            ]);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_owner_review_requires_communication_punctuality_and_returned_condition_ratings(): void
    {
        $borrower = User::factory()->create();
        $owner = User::factory()->create();
        $transaction = $this->createTransaction($borrower, $owner, 'City bicycle');

        $response = $this->actingAs($owner)
            ->from(route('reviews.create', $transaction))
            ->post(route('reviews.store', $transaction), [
                'type' => 'user',
                'rating' => 5,
            ]);

        $response
            ->assertRedirect(route('reviews.create', $transaction))
            ->assertSessionHasErrors([
                'communication_rating' => 'Please rate communication.',
                'punctuality_rating' => 'Please rate punctuality.',
                'returned_condition_rating' => 'Please rate the condition of the returned item.',
            ]);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_nonparticipant_cannot_open_a_review_page(): void
    {
        $borrower = User::factory()->create();
        $owner = User::factory()->create();
        $transaction = $this->createTransaction($borrower, $owner, 'Physics textbook');

        $this->actingAs(User::factory()->create())
            ->get(route('reviews.create', $transaction))
            ->assertForbidden();
    }

    private function createTransaction(User $borrower, User $owner, string $itemName): Transaction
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
            'description' => 'An item for a review test.',
            'condition' => 'Good',
            'price_per_day' => 0,
            'pickup_location' => 'ITS Library, main entrance',
            'availability' => 'Available',
        ]);
        $listing->owner_id = $owner->id;
        $listing->listing_status = 'Published';
        $listing->save();
        $request = SharingRequest::query()->create([
            'requester_id' => $borrower->id,
            'item_listing_id' => $listing->id,
            'start_date' => '2026-11-03',
            'end_date' => '2026-11-17',
            'status' => 'Accepted',
        ]);

        return Transaction::query()->create([
            'sharing_request_id' => $request->id,
            'start_date' => '2026-11-03',
            'end_date' => '2026-11-17',
            'status' => 'Completed',
            'total_price' => 0,
            'completed_at' => '2026-11-17 12:00:00',
        ]);
    }
}
