<?php

namespace Tests\Feature;

use App\Models\BorrowerBlacklist;
use App\Models\ItemListing;
use App\Models\SharingRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SharingRequestStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_form_shows_item_and_live_estimate(): void
    {
        $owner = User::factory()->create(['name' => 'Budi Santoso']);
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Renting', 25000, minimumRentalDays: 2);

        $response = $this->actingAs($borrower)->get(route('requests.create', $listing));

        $response
            ->assertOk()
            ->assertSee('Rent Formal blazer')
            ->assertSee('Budi Santoso')
            ->assertSee('Informatics building, ground floor lobby')
            ->assertSee('Estimated total')
            ->assertSee('data-price-per-day="25000"', false)
            ->assertSee('data-minimum-days="2"', false)
            ->assertSee('Choose your dates to see the total.');
    }

    public function test_missing_dates_are_returned_with_field_errors(): void
    {
        $listing = $this->createListing(User::factory()->create(), 'Renting');
        $borrower = User::factory()->create();

        $response = $this->actingAs($borrower)
            ->from(route('requests.create', $listing))
            ->post(route('requests.store', $listing));

        $response
            ->assertRedirect(route('requests.create', $listing))
            ->assertSessionHasErrors([
                'start_date' => 'Choose a start date.',
                'end_date' => 'Choose an end date.',
            ]);
        $this->assertDatabaseCount('sharing_requests', 0);
    }

    public function test_past_dates_are_rejected_with_field_errors(): void
    {
        $this->travelTo('2026-12-14 12:00:00');
        $listing = $this->createListing(User::factory()->create(), 'Renting');
        $borrower = User::factory()->create();

        $response = $this->actingAs($borrower)
            ->from(route('requests.create', $listing))
            ->post(route('requests.store', $listing), [
                'start_date' => '2026-12-13',
                'end_date' => '2026-12-13',
            ]);

        $response
            ->assertRedirect(route('requests.create', $listing))
            ->assertSessionHasErrors([
                'start_date' => 'Start date is in the past. Choose today or a later date.',
                'end_date' => 'End date is in the past. Choose today or a later date.',
            ]);
        $this->assertDatabaseCount('sharing_requests', 0);
    }

    public function test_malformed_dates_are_rejected_with_field_errors(): void
    {
        $listing = $this->createListing(User::factory()->create(), 'Renting');
        $borrower = User::factory()->create();

        $response = $this->actingAs($borrower)
            ->from(route('requests.create', $listing))
            ->post(route('requests.store', $listing), [
                'start_date' => 'not-a-date',
                'end_date' => '2026-02-30',
            ]);

        $response
            ->assertRedirect(route('requests.create', $listing))
            ->assertSessionHasErrors([
                'start_date' => 'Choose a valid start date.',
                'end_date' => 'Choose a valid end date.',
            ]);
        $this->assertDatabaseCount('sharing_requests', 0);
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $this->travelTo('2026-12-14 12:00:00');
        $listing = $this->createListing(User::factory()->create(), 'Renting');
        $borrower = User::factory()->create();

        $response = $this->actingAs($borrower)
            ->from(route('requests.create', $listing))
            ->post(route('requests.store', $listing), [
                'start_date' => '2026-12-16',
                'end_date' => '2026-12-15',
            ]);

        $response
            ->assertRedirect(route('requests.create', $listing))
            ->assertSessionHasErrors([
                'end_date' => 'End date is before the start date. Choose an end date on or after the start.',
            ]);
        $this->assertDatabaseCount('sharing_requests', 0);
    }

    public function test_lending_period_longer_than_the_limit_is_rejected(): void
    {
        $this->travelTo('2026-12-14 12:00:00');
        $listing = $this->createListing(User::factory()->create(), 'Lending', maximumLoanDays: 3);
        $borrower = User::factory()->create();

        $response = $this->actingAs($borrower)
            ->from(route('requests.create', $listing))
            ->post(route('requests.store', $listing), [
                'start_date' => '2026-12-15',
                'end_date' => '2026-12-18',
            ]);

        $response
            ->assertRedirect(route('requests.create', $listing))
            ->assertSessionHasErrors([
                'end_date' => 'The loan period cannot be longer than 3 days.',
            ]);
        $this->assertDatabaseCount('sharing_requests', 0);
    }

    public function test_rental_period_shorter_than_the_minimum_is_rejected(): void
    {
        $this->travelTo('2026-12-14 12:00:00');
        $listing = $this->createListing(User::factory()->create(), 'Renting', minimumRentalDays: 3);
        $borrower = User::factory()->create();

        $response = $this->actingAs($borrower)
            ->from(route('requests.create', $listing))
            ->post(route('requests.store', $listing), [
                'start_date' => '2026-12-15',
                'end_date' => '2026-12-16',
            ]);

        $response
            ->assertRedirect(route('requests.create', $listing))
            ->assertSessionHasErrors([
                'end_date' => 'The rental period must be at least 3 days.',
            ]);
        $this->assertDatabaseCount('sharing_requests', 0);
    }

    public function test_accepted_request_overlap_is_shown_on_the_form(): void
    {
        $this->travelTo('2026-12-14 12:00:00');
        $owner = User::factory()->create();
        $listing = $this->createListing($owner, 'Renting');
        $existingBorrower = User::factory()->create();
        $this->createRequest($listing, $existingBorrower, '2026-12-17', '2026-12-19', 'Accepted');
        $borrower = User::factory()->create();

        $response = $this->actingAs($borrower)
            ->from(route('requests.create', $listing))
            ->followingRedirects()
            ->post(route('requests.store', $listing), [
                'start_date' => '2026-12-19',
                'end_date' => '2026-12-20',
            ]);

        $response
            ->assertOk()
            ->assertSee('Not available for these dates, choose another period.')
            ->assertSee('value="2026-12-19"', false)
            ->assertSee('value="2026-12-20"', false)
            ->assertSee('border-[#e34d43]', false);
        $this->assertDatabaseCount('sharing_requests', 1);
    }

    public function test_owner_blacklist_shows_blocked_state_and_rejects_submission(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Renting');
        BorrowerBlacklist::query()->create([
            'owner_id' => $owner->id,
            'blocked_user_id' => $borrower->id,
        ]);

        $formResponse = $this->actingAs($borrower)->get(route('requests.create', $listing));
        $formResponse
            ->assertOk()
            ->assertSee('This owner is not accepting requests from you.')
            ->assertSee('Back to Explore')
            ->assertSee('Send request')
            ->assertSee('disabled', false);

        $this->post(route('requests.store', $listing), [
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
        ])->assertRedirect(route('explore.show', $listing));
        $this->assertDatabaseCount('sharing_requests', 0);
    }

    public function test_booked_item_shows_unavailable_state_and_rejects_submission(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Renting');
        $listing->availability = 'Booked';
        $listing->save();

        $response = $this->actingAs($borrower)->get(route('requests.create', $listing));

        $response
            ->assertOk()
            ->assertSee('This item is currently borrowed.')
            ->assertSee('disabled', false);

        $this->post(route('requests.store', $listing), [
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
        ])->assertRedirect(route('explore.show', $listing));

        $this->assertDatabaseCount('sharing_requests', 0);
    }

    public function test_owner_sees_own_item_warning_instead_of_a_request_form(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner, 'Renting');

        $response = $this->actingAs($owner)->get(route('requests.create', $listing));

        $response
            ->assertOk()
            ->assertSee('You cannot request your own item')
            ->assertSee('This listing belongs to you.')
            ->assertSee(route('listings.edit', $listing), false)
            ->assertSee('disabled', false);
    }

    public function test_existing_pending_request_shows_link_and_rejects_duplicate(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Renting');
        $pendingRequest = $this->createRequest(
            $listing,
            $borrower,
            today()->addDay()->toDateString(),
            today()->addDays(2)->toDateString(),
            'Pending',
        );

        $response = $this->actingAs($borrower)->get(route('requests.create', $listing));
        $response
            ->assertOk()
            ->assertSee('You already have a pending request for this item')
            ->assertSee(route('transactions.index', ['tab' => 'pending']), false)
            ->assertSee('View your request');

        $this->post(route('requests.store', $listing), [
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(5)->toDateString(),
        ])->assertRedirect(route('explore.show', $listing));

        $this->assertDatabaseCount('sharing_requests', 1);
        $this->assertModelExists($pendingRequest);
    }

    public function test_owner_cannot_submit_a_request_for_own_listing(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner, 'Renting');

        $this->actingAs($owner)
            ->post(route('requests.store', $listing), [
                'start_date' => today()->addDay()->toDateString(),
                'end_date' => today()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('explore.show', $listing));

        $this->assertDatabaseCount('sharing_requests', 0);
    }

    public function test_valid_request_is_saved_pending_and_redirects_to_transactions(): void
    {
        $this->travelTo('2026-12-14 12:00:00');
        $owner = User::factory()->create();
        $borrower = User::factory()->create();
        $listing = $this->createListing($owner, 'Renting', 25000, minimumRentalDays: 2);

        $response = $this->actingAs($borrower)->post(route('requests.store', $listing), [
            'start_date' => '2026-12-15',
            'end_date' => '2026-12-16',
            'note' => 'I need it for a presentation.',
        ]);

        $response
            ->assertRedirect(route('transactions.index', ['tab' => 'pending']))
            ->assertSessionHas('success', 'Your request has been sent. The owner will review it.');
        $sharingRequest = SharingRequest::query()->sole();

        $this->assertSame($borrower->id, $sharingRequest->requester_id);
        $this->assertSame($listing->id, $sharingRequest->item_listing_id);
        $this->assertSame('2026-12-15', $sharingRequest->start_date->toDateString());
        $this->assertSame('2026-12-16', $sharingRequest->end_date->toDateString());
        $this->assertSame('I need it for a presentation.', $sharingRequest->note);
        $this->assertSame('Pending', $sharingRequest->status);
    }

    private function createListing(
        User $owner,
        string $type,
        float $price = 25000,
        ?int $maximumLoanDays = null,
        ?int $minimumRentalDays = null,
    ): ItemListing {
        $categoryId = (int) DB::table('categories')->insertGetId([
            'category_name' => 'Clothing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $listingTypeId = (int) DB::table('listing_types')->insertGetId([
            'type_name' => $type,
            'max_loan_days' => $maximumLoanDays,
            'min_rental_days' => $minimumRentalDays,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $listing = new ItemListing([
            'category_id' => $categoryId,
            'listing_type_id' => $listingTypeId,
            'item_name' => 'Formal blazer',
            'description' => 'A blazer for presentations.',
            'condition' => 'Good',
            'price_per_day' => $price,
            'pickup_location' => 'Informatics building, ground floor lobby',
            'availability' => 'Available',
        ]);
        $listing->owner_id = $owner->id;
        $listing->listing_status = 'Published';
        $listing->save();

        return $listing;
    }

    private function createRequest(
        ItemListing $listing,
        User $borrower,
        string $startDate,
        string $endDate,
        string $status,
    ): SharingRequest {
        return SharingRequest::query()->create([
            'requester_id' => $borrower->id,
            'item_listing_id' => $listing->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $status,
        ]);
    }
}
