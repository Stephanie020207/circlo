<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ItemListingStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_item_form_shows_the_photo_and_listing_sections(): void
    {
        $this->createLookupData();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('listings.create'));

        $response
            ->assertOk()
            ->assertSee('Back to My items')
            ->assertSee('0 of 5 photos. JPG or PNG, up to 5 MB each. The first photo is the cover.')
            ->assertSee('How you offer it')
            ->assertSee('Pickup and availability')
            ->assertSee('Optional');
    }

    public function test_missing_required_fields_return_the_design_error_messages(): void
    {
        $this->createLookupData();

        $response = $this->actingAs(User::factory()->create())
            ->from(route('listings.create'))
            ->followingRedirects()
            ->post(route('listings.store'));

        $response
            ->assertOk()
            ->assertSee('Enter the item name.')
            ->assertSee('Choose a category.')
            ->assertSee('Choose the condition.')
            ->assertSee('Choose one listing type: Sharing, Lending, or Renting.')
            ->assertSee('Choose where borrowers pick it up.')
            ->assertSee('Add at least one photo of the item.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('border-[#e34d43]', false);
    }

    public function test_non_jpg_or_png_photos_return_the_filename_in_the_error(): void
    {
        ['category_id' => $categoryId, 'lending_id' => $listingTypeId] = $this->createLookupData();
        $payload = $this->validPayload($categoryId, $listingTypeId);
        $payload['photos'] = [
            UploadedFile::fake()->createWithContent('item-receipt.heic', 'not an image'),
        ];

        $response = $this->actingAs(User::factory()->create())
            ->from(route('listings.create'))
            ->post(route('listings.store'), $payload);

        $response
            ->assertRedirect(route('listings.create'))
            ->assertInvalid([
                'photos.0' => 'item-receipt.heic is not a JPG or PNG. Choose a JPG or PNG photo.',
            ]);
    }

    public function test_photos_over_five_mb_return_the_filename_in_the_error(): void
    {
        ['category_id' => $categoryId, 'lending_id' => $listingTypeId] = $this->createLookupData();
        $payload = $this->validPayload($categoryId, $listingTypeId);
        $payload['photos'] = [
            UploadedFile::fake()->create('IMG_2041.jpg', 5121, 'image/jpeg'),
        ];

        $response = $this->actingAs(User::factory()->create())
            ->from(route('listings.create'))
            ->post(route('listings.store'), $payload);

        $response
            ->assertRedirect(route('listings.create'))
            ->assertInvalid([
                'photos.0' => 'IMG_2041.jpg is larger than 5 MB. Choose a smaller photo or resize it.',
            ]);
    }

    public function test_more_than_five_photos_are_rejected(): void
    {
        ['category_id' => $categoryId, 'lending_id' => $listingTypeId] = $this->createLookupData();
        $payload = $this->validPayload($categoryId, $listingTypeId);
        $payload['photos'] = collect(range(1, 6))
            ->map(fn (int $number): UploadedFile => UploadedFile::fake()->image("photo-$number.jpg", 1, 1))
            ->all();

        $response = $this->actingAs(User::factory()->create())
            ->from(route('listings.create'))
            ->post(route('listings.store'), $payload);

        $response
            ->assertRedirect(route('listings.create'))
            ->assertInvalid([
                'photos' => 'You can add up to 5 photos. Remove one before adding another.',
            ]);
    }

    public function test_sharing_item_is_saved_as_an_unpublished_draft_without_a_description(): void
    {
        ['category_id' => $categoryId, 'sharing_id' => $listingTypeId] = $this->createLookupData();
        $payload = $this->validPayload($categoryId, $listingTypeId);
        $payload['price_per_day'] = 2500;
        $payload['availability'] = 'Booked';
        $payload['photos'] = [UploadedFile::fake()->image('cover.jpg', 1, 1)];
        $owner = User::factory()->create();

        $response = $this->actingAs($owner)
            ->post(route('listings.store'), $payload);

        $listing = ItemListing::query()->firstOrFail();

        $response
            ->assertRedirect(route('listings.show', $listing));
        $this->assertModelExists($listing);
        $this->assertSame('', $listing->description);
        $this->assertSame('Booked', $listing->availability);
        $this->assertSame('Draft', $listing->listing_status);
        $this->assertSame(0.0, (float) $listing->price_per_day);
        $this->assertDatabaseCount('listing_photos', 1);

        $this->get(route('listings.show', $listing))
            ->assertOk()
            ->assertSee('Listing preview')
            ->assertSee('Nothing is')
            ->assertSee('published yet.')
            ->assertSee('Back to edit')
            ->assertSee('Publish listing');
    }

    /**
     * @return array{category_id: int, sharing_id: int, lending_id: int, renting_id: int}
     */
    private function createLookupData(): array
    {
        $categoryId = (int) DB::table('categories')->insertGetId([
            'category_name' => 'Books',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sharingId = $this->createListingType('Sharing');
        $lendingId = $this->createListingType('Lending');
        $rentingId = $this->createListingType('Renting');

        return [
            'category_id' => $categoryId,
            'sharing_id' => $sharingId,
            'lending_id' => $lendingId,
            'renting_id' => $rentingId,
        ];
    }

    private function createListingType(string $typeName): int
    {
        return (int) DB::table('listing_types')->insertGetId([
            'type_name' => $typeName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(int $categoryId, int $listingTypeId): array
    {
        return [
            'item_name' => 'Scientific calculator',
            'category_id' => $categoryId,
            'listing_type_id' => $listingTypeId,
            'condition' => 'Good',
            'price_per_day' => 0,
            'pickup_location' => 'Campus Library',
            'availability' => 'Available',
        ];
    }
}
