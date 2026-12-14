<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemListingPublishTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_publish_a_draft_and_open_the_public_listing(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createDraftListing($owner);

        $response = $this->actingAs($owner)
            ->post(route('listings.publish', $listing));

        $response
            ->assertRedirect(route('explore.show', $listing))
            ->assertSessionHas('success', 'Your listing has been published.');
        $this->assertSame('Published', $listing->fresh()->listing_status);

        $this->get(route('explore.show', $listing))
            ->assertOk()
            ->assertSee('Scientific calculator');
    }

    public function test_another_user_cannot_publish_a_draft(): void
    {
        $listing = $this->createDraftListing(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('listings.publish', $listing))
            ->assertForbidden();

        $this->assertSame('Draft', $listing->fresh()->listing_status);
    }

    public function test_drafts_are_not_available_through_explore(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createDraftListing($owner);

        $this->actingAs($owner)
            ->get(route('explore.show', $listing))
            ->assertNotFound();
    }

    public function test_another_user_cannot_open_a_draft_preview(): void
    {
        $listing = $this->createDraftListing(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('listings.show', $listing))
            ->assertForbidden();
    }

    public function test_draft_photos_are_only_available_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createDraftListing($owner);
        $photo = $listing->photos()->create(['photo' => 'private draft image']);

        $this->actingAs(User::factory()->create())
            ->get(route('photos.show', $photo))
            ->assertNotFound();
    }

    private function createDraftListing(User $owner): ItemListing
    {
        $categoryId = (int) DB::table('categories')->insertGetId([
            'category_name' => 'Books',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $listingTypeId = (int) DB::table('listing_types')->insertGetId([
            'type_name' => 'Lending',
            'max_loan_days' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $listing = new ItemListing([
            'category_id' => $categoryId,
            'listing_type_id' => $listingTypeId,
            'item_name' => 'Scientific calculator',
            'description' => 'A calculator for class.',
            'condition' => 'Good',
            'price_per_day' => 0,
            'pickup_location' => 'Campus Library',
            'availability' => 'Available',
        ]);
        $listing->owner_id = $owner->id;
        $listing->listing_status = 'Draft';
        $listing->save();

        return $listing;
    }
}
