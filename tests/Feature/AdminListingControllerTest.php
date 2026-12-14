<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminListingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_by_item_or_owner_and_filter_listing_status(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create(['name' => 'Alya Putri']);
        $otherOwner = User::factory()->create(['name' => 'Budi Santoso']);

        $published = $this->createListing($owner, 'Camera tripod');
        $removed = $this->createListing($otherOwner, 'Toolbox set', 'Removed');

        $this->actingAs($admin)
            ->get(route('admin.listings.index', ['q' => 'Alya']))
            ->assertOk()
            ->assertSee('Camera tripod')
            ->assertSee('Alya Putri')
            ->assertDontSee('Toolbox set');

        $this->get(route('admin.listings.index', ['status' => 'Removed']))
            ->assertOk()
            ->assertSee('Toolbox set')
            ->assertSee(route('admin.listings.show', $removed), false)
            ->assertDontSee('Camera tripod');

        $this->get(route('admin.listings.index', ['q' => 'tripod']))
            ->assertOk()
            ->assertSee(route('admin.listings.remove', $published), false);
    }

    public function test_admin_can_view_removed_listings_without_student_actions(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create(['name' => 'Rizky Pratama']);
        $listing = $this->createListing($owner, 'Toolbox set', 'Removed');
        $photo = $listing->photos()->create([
            'photo' => 'listing photo bytes',
            'position' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.listings.show', $listing))
            ->assertOk()
            ->assertSee('Toolbox set')
            ->assertSee('Removed')
            ->assertSee('Admin preview')
            ->assertSee('Back to Listings')
            ->assertSee(route('photos.show', $photo), false)
            ->assertDontSee('Request to borrow')
            ->assertDontSee('Report listing');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.listings.show', $listing))
            ->assertForbidden();
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function createListing(User $owner, string $itemName, string $status = 'Published'): ItemListing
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
            'description' => 'An item for an admin listing test.',
            'condition' => 'Good',
            'price_per_day' => 0,
            'pickup_location' => 'Library lobby',
            'availability' => 'Available',
        ]);
        $listing->owner_id = $owner->id;
        $listing->listing_status = $status;
        $listing->save();

        return $listing;
    }
}
