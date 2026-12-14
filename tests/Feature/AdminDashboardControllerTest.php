<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\Report;
use App\Models\SharingRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_platform_metrics_and_recent_pending_reports(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $activeStudent = User::factory()->create(['name' => 'Ari Active']);
        $suspendedStudent = User::factory()->create(['name' => 'Sam Suspended']);
        $suspendedStudent->forceFill(['account_status' => 'Suspended'])->save();

        $publishedListing = $this->createListing($activeStudent, 'Published Camera');
        $removedListing = $this->createListing($activeStudent, 'Removed Camera', 'Removed');

        $request = SharingRequest::query()->create([
            'requester_id' => $suspendedStudent->id,
            'item_listing_id' => $publishedListing->id,
            'start_date' => today()->subDays(5)->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
            'status' => 'Accepted',
        ]);
        Transaction::query()->create([
            'sharing_request_id' => $request->id,
            'start_date' => today()->subDays(5)->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
            'status' => 'Active',
            'total_price' => 100,
        ]);

        $this->createReport($activeStudent, $suspendedStudent, null, 'User report', 'High');
        $this->createReport($activeStudent, null, $publishedListing, 'Listing report', 'Medium');
        $this->createReport($activeStudent, $suspendedStudent, null, 'Resolved report', 'High', 'Resolved');

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats === [
                'total_users' => 2,
                'active_users' => 1,
                'total_items' => 2,
                'removed_items' => 1,
                'active_transactions' => 1,
                'overdue_transactions' => 1,
                'pending_reports' => 2,
                'high_severity_reports' => 1,
            ])
            ->assertSee('Platform status on')
            ->assertSee('Recent reports')
            ->assertSee('Sam Suspended')
            ->assertSee('Published Camera')
            ->assertDontSee('Resolved report')
            ->assertSee('2 pending reports', false)
            ->assertSee('Open report')
            ->assertSee('All reports');
    }

    public function test_only_admins_can_open_the_dashboard_and_admin_navigation_is_distinct(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Incoming requests')
            ->assertDontSee('Reports');

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin')
            ->assertSee('Reports')
            ->assertSee('Transactions')
            ->assertSee('No pending reports')
            ->assertDontSee('Admin console');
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
            'description' => 'An item for a dashboard test.',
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

    private function createReport(
        User $reporter,
        ?User $targetAccount,
        ?ItemListing $targetListing,
        string $reason,
        string $severity,
        string $status = 'Pending',
    ): Report {
        return Report::query()->forceCreate([
            'reporter_id' => $reporter->id,
            'report_type' => $targetAccount === null ? 'listing' : 'user',
            'reason' => $reason,
            'description' => 'A dashboard test report.',
            'severity' => $severity,
            'status' => $status,
            'target_account_id' => $targetAccount?->id,
            'target_listing_id' => $targetListing?->id,
        ]);
    }
}
