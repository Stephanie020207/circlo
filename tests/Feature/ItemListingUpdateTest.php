<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemListingUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_form_shows_listing_details_and_saved_photos(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $photo = $listing->photos()->create(['photo' => 'cover bytes', 'position' => 0]);

        $response = $this->actingAs($owner)->get(route('listings.edit', $listing));

        $response
            ->assertOk()
            ->assertSee('Edit item')
            ->assertSee('Changes show on the listing right away.')
            ->assertSee('value="City bicycle"', false)
            ->assertSee('Minimum rental (days)')
            ->assertSee(route('photos.show', $photo), false)
            ->assertSee('Save changes')
            ->assertSee('Delete listing');
    }

    public function test_another_user_cannot_open_the_edit_form(): void
    {
        $listing = $this->createListing(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('listings.edit', $listing))
            ->assertForbidden();
    }

    public function test_edit_form_escapes_listing_text(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $listing->item_name = '<script>alert(1)</script>';
        $listing->description = '<img src=x onerror=alert(1)>';
        $listing->save();

        $response = $this->actingAs($owner)->get(route('listings.edit', $listing));

        $response
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_edit_form_shows_active_loan_warning_and_disables_mutating_controls(): void
    {
        $owner = User::factory()->create();
        $borrower = User::factory()->create(['name' => 'Alya Putri']);
        $listing = $this->createListing($owner);
        $this->createActiveLoan($listing, $borrower);

        $response = $this->actingAs($owner)->get(route('listings.edit', $listing));

        $response
            ->assertOk()
            ->assertSee('Editing and deleting are turned off during an active loan.')
            ->assertSee('Alya Putri')
            ->assertSee('13 Dec 2026')
            ->assertSee('form="delete-listing-form" disabled', false)
            ->assertSee('type="submit" disabled', false);
    }

    public function test_invalid_update_returns_the_edit_form_with_field_errors(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);

        $response = $this->actingAs($owner)
            ->from(route('listings.edit', $listing))
            ->followingRedirects()
            ->put(route('listings.update', $listing));

        $response
            ->assertOk()
            ->assertSee('Enter the item name.')
            ->assertSee('Choose a category.')
            ->assertSee('Choose the condition.')
            ->assertSee('Choose one listing type: Sharing, Lending, or Renting.')
            ->assertSee('Choose where borrowers pick it up.')
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_update_replaces_and_removes_only_the_selected_photos(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $coverPhoto = $listing->photos()->create(['photo' => 'old cover bytes', 'position' => 0]);
        $removedPhoto = $listing->photos()->create(['photo' => 'remove these bytes', 'position' => 1]);
        $payload = $this->validPayload($listing);
        $payload['item_name'] = 'City bicycle serviced';
        $payload['photo_state_submitted'] = '1';
        $payload['existing_photos'] = [0 => $coverPhoto->id];
        $payload['photos'] = [
            0 => UploadedFile::fake()->image('replacement.jpg', 1, 1),
            2 => UploadedFile::fake()->image('basket.png', 1, 1),
        ];

        $response = $this->actingAs($owner)
            ->put(route('listings.update', $listing), $payload);

        $response->assertRedirect(route('listings.show', $listing));
        $this->assertSame('City bicycle serviced', $listing->fresh()->item_name);
        $this->assertDatabaseCount('listing_photos', 2);
        $this->assertDatabaseHas('listing_photos', ['id' => $coverPhoto->id, 'position' => 0]);
        $this->assertDatabaseMissing('listing_photos', ['id' => $removedPhoto->id]);
        $this->assertDatabaseHas('listing_photos', ['item_listing_id' => $listing->id, 'position' => 2]);
    }

    public function test_update_without_photo_fields_keeps_saved_photos(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $photo = $listing->photos()->create(['photo' => 'cover bytes', 'position' => 0]);

        $response = $this->actingAs($owner)
            ->put(route('listings.update', $listing), $this->validPayload($listing));

        $response->assertRedirect(route('listings.show', $listing));
        $this->assertDatabaseHas('listing_photos', ['id' => $photo->id]);
    }

    public function test_update_can_remove_all_saved_photos(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $listing->photos()->create(['photo' => 'cover bytes', 'position' => 0]);
        $listing->photos()->create(['photo' => 'second photo bytes', 'position' => 1]);
        $payload = $this->validPayload($listing);
        $payload['photo_state_submitted'] = '1';

        $response = $this->actingAs($owner)
            ->put(route('listings.update', $listing), $payload);

        $response->assertRedirect(route('listings.show', $listing));
        $this->assertDatabaseCount('listing_photos', 0);
    }

    public function test_update_rejects_a_photo_from_another_listing(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $ownPhoto = $listing->photos()->create(['photo' => 'own photo', 'position' => 0]);
        $otherListing = new ItemListing([
            'category_id' => $listing->category_id,
            'listing_type_id' => $listing->listing_type_id,
            'item_name' => 'Another bicycle',
            'description' => 'Another item.',
            'condition' => 'Good',
            'price_per_day' => 20000,
            'pickup_location' => 'ITS Library, main entrance',
            'availability' => 'Available',
        ]);
        $otherListing->owner_id = $owner->id;
        $otherListing->listing_status = 'Published';
        $otherListing->save();
        $otherPhoto = $otherListing->photos()->create(['photo' => 'other photo', 'position' => 0]);
        $payload = $this->validPayload($listing);
        $payload['photo_state_submitted'] = '1';
        $payload['existing_photos'] = [0 => $otherPhoto->id];

        $response = $this->actingAs($owner)
            ->from(route('listings.edit', $listing))
            ->put(route('listings.update', $listing), $payload);

        $response->assertRedirect(route('listings.edit', $listing));
        $response->assertSessionHasErrors('existing_photos.0');
        $this->assertDatabaseHas('listing_photos', ['id' => $ownPhoto->id]);
        $this->assertDatabaseHas('listing_photos', ['id' => $otherPhoto->id]);
    }

    public function test_update_rejects_more_than_five_photo_slots(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $photoIds = [];

        foreach (range(0, 4) as $position) {
            $photoIds[$position] = $listing->photos()
                ->create(['photo' => "photo $position", 'position' => $position])
                ->id;
        }

        $payload = $this->validPayload($listing);
        $payload['photo_state_submitted'] = '1';
        $payload['existing_photos'] = $photoIds;
        $payload['photos'] = [5 => UploadedFile::fake()->image('sixth.jpg', 1, 1)];

        $response = $this->actingAs($owner)
            ->from(route('listings.edit', $listing))
            ->put(route('listings.update', $listing), $payload);

        $response
            ->assertRedirect(route('listings.edit', $listing))
            ->assertInvalid([
                'photos' => 'You can add up to 5 photos. Remove one before adding another.',
            ]);
        $this->assertDatabaseCount('listing_photos', 5);
    }

    public function test_active_loan_prevents_a_direct_update(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $this->createActiveLoan($listing, User::factory()->create());
        $payload = $this->validPayload($listing);
        $payload['item_name'] = 'Changed during loan';

        $response = $this->actingAs($owner)
            ->put(route('listings.update', $listing), $payload);

        $response->assertRedirect(route('listings.index'))->assertSessionHas('error');
        $this->assertSame('City bicycle', $listing->fresh()->item_name);
    }

    public function test_active_loan_prevents_a_direct_delete(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $this->createActiveLoan($listing, User::factory()->create());

        $response = $this->actingAs($owner)
            ->delete(route('listings.destroy', $listing));

        $response->assertRedirect(route('listings.index'))->assertSessionHas('error');
        $this->assertSame('Published', $listing->fresh()->listing_status);
    }

    private function createListing(User $owner): ItemListing
    {
        $categoryId = (int) DB::table('categories')->insertGetId([
            'category_name' => 'Sports',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $listingTypeId = (int) DB::table('listing_types')->insertGetId([
            'type_name' => 'Renting',
            'min_rental_days' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $listing = new ItemListing([
            'category_id' => $categoryId,
            'listing_type_id' => $listingTypeId,
            'item_name' => 'City bicycle',
            'description' => 'A city bicycle with a front basket and lock.',
            'condition' => 'Good',
            'price_per_day' => 20000,
            'pickup_location' => 'ITS Library, main entrance',
            'availability' => 'Available',
        ]);
        $listing->owner_id = $owner->id;
        $listing->listing_status = 'Published';
        $listing->save();

        return $listing;
    }

    private function createActiveLoan(ItemListing $listing, User $borrower): void
    {
        $sharingRequestId = (int) DB::table('sharing_requests')->insertGetId([
            'requester_id' => $borrower->id,
            'item_listing_id' => $listing->id,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-13',
            'status' => 'Accepted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('transactions')->insert([
            'sharing_request_id' => $sharingRequestId,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-13',
            'status' => 'Active',
            'total_price' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(ItemListing $listing): array
    {
        return [
            'item_name' => 'City bicycle',
            'category_id' => $listing->category_id,
            'listing_type_id' => $listing->listing_type_id,
            'condition' => 'Good',
            'description' => 'A city bicycle with a front basket and lock.',
            'price_per_day' => 20000,
            'pickup_location' => 'ITS Library, main entrance',
            'availability' => 'Available',
        ];
    }
}
