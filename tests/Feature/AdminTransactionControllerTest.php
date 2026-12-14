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

class AdminTransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_monitor_shows_transaction_status_and_searchable_parties(): void
    {
        $this->travelTo('2026-12-14 10:00:00');

        $admin = $this->createAdmin();
        $owner = User::factory()->create(['name' => 'Budi Santoso']);
        $borrower = User::factory()->create(['name' => 'Alya Putri']);
        $otherBorrower = User::factory()->create(['name' => 'Nadia Anisa']);

        $awaitingListing = $this->createListing($owner, 'MacBook Air M1');
        $overdueListing = $this->createListing($owner, 'Camera tripod');
        $completedListing = $this->createListing($owner, 'City bicycle');

        $awaiting = $this->createTransaction(
            $this->createRequest($awaitingListing, $borrower, '2026-12-08', '2026-12-13'),
            'Active',
            '2026-12-08',
            '2026-12-13',
        );
        ItemReturn::query()->create([
            'transaction_id' => $awaiting->id,
            'return_date' => '2026-12-13',
            'status' => 'Awaiting Confirmation',
            'is_late' => true,
        ]);

        $this->createTransaction(
            $this->createRequest($overdueListing, $otherBorrower, '2026-12-06', '2026-12-12'),
            'Active',
            '2026-12-06',
            '2026-12-12',
        );
        $completed = $this->createTransaction(
            $this->createRequest($completedListing, $borrower, '2026-11-10', '2026-11-14'),
            'Completed',
            '2026-11-10',
            '2026-11-14',
        );

        $this->actingAs($admin)
            ->get(route('admin.transactions.index'))
            ->assertOk()
            ->assertSee('Every accepted request, from pickup to confirmed return. Pending requests are not transactions.')
            ->assertSee('TX-0001')
            ->assertSee('MacBook Air M1')
            ->assertSee('Alya Putri')
            ->assertSee('Budi Santoso')
            ->assertSee('Active')
            ->assertSee('Awaiting confirmation')
            ->assertSee('Overdue')
            ->assertSee('Completed')
            ->assertSee(route('admin.transactions.show', $completed), false)
            ->assertSee('Search item, owner or borrower')
            ->assertSee('From')
            ->assertSee('To');

        $this->get(route('admin.transactions.index', ['q' => 'ALYA']))
            ->assertOk()
            ->assertSee('MacBook Air M1')
            ->assertDontSee('Camera tripod');
    }

    public function test_admin_monitor_filters_by_status_and_overlapping_date_range(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create(['name' => 'Rizky Pratama']);
        $borrower = User::factory()->create(['name' => 'Alya Putri']);

        $overlappingListing = $this->createListing($owner, 'Scientific calculator');
        $outsideListing = $this->createListing($owner, 'Formal blazer');
        $active = $this->createTransaction(
            $this->createRequest($overlappingListing, $borrower, '2026-12-08', '2026-12-13'),
            'Active',
            '2026-12-08',
            '2026-12-13',
        );
        $completed = $this->createTransaction(
            $this->createRequest($outsideListing, $borrower, '2026-11-10', '2026-11-13'),
            'Completed',
            '2026-11-10',
            '2026-11-13',
        );

        $this->actingAs($admin)
            ->get(route('admin.transactions.index', ['status' => 'Active']))
            ->assertOk()
            ->assertSee('Scientific calculator')
            ->assertDontSee('Formal blazer');

        $this->get(route('admin.transactions.index', [
            'status' => 'Completed',
            'from' => '2026-11-12',
            'to' => '2026-11-15',
        ]))
            ->assertOk()
            ->assertSee('Formal blazer')
            ->assertSee(route('admin.transactions.show', $completed), false)
            ->assertDontSee('Scientific calculator');

        $this->get(route('admin.transactions.index', [
            'from' => '2026-12-10',
            'to' => '2026-12-11',
        ]))
            ->assertOk()
            ->assertSee('Scientific calculator')
            ->assertDontSee('Formal blazer');

        $this->get(route('admin.transactions.index', [
            'from' => '2026-12-20',
            'to' => '2026-12-10',
        ]))
            ->assertRedirect(route('admin.transactions.index'))
            ->assertSessionHasErrors(['to']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.transactions.index'))
            ->assertForbidden();
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function createListing(User $owner, string $itemName): ItemListing
    {
        $categoryId = DB::table('categories')->insertGetId([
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
            'description' => 'An item for an admin transaction test.',
            'condition' => 'Good',
            'price_per_day' => 0,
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
        string $status,
        string $startDate,
        string $endDate,
    ): Transaction {
        return Transaction::query()->create([
            'sharing_request_id' => $request->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $status,
            'total_price' => 0,
            'completed_at' => $status === 'Completed' ? now() : null,
        ]);
    }
}
