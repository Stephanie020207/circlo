<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_filter_reports_and_select_a_report_for_details(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $reporter = User::factory()->create(['name' => 'Budi Santoso']);
        $targetUser = User::factory()->create(['name' => 'Dimas Hakim']);
        $listingOwner = User::factory()->create();
        $listing = $this->createListing($listingOwner, 'Cordless drill');
        $resolvedListing = $this->createListing($listingOwner, 'Formal blazer');

        $resolvedReport = $this->createReport(
            $reporter,
            null,
            $resolvedListing,
            'Misleading description',
            'Medium',
            'Resolved',
            now()->subDays(20),
        );
        $this->createReport(
            $reporter,
            null,
            $listing,
            'Damaged item',
            'Medium',
            'Pending',
            now()->subDays(2),
        );
        $pendingUserReport = $this->createReport(
            $reporter,
            $targetUser,
            null,
            'Unresponsive',
            'Low',
            'Pending',
            now()->subDay(),
        );

        $allReportsResponse = $this->actingAs($admin)->get(route('admin.reports.index'));

        $allReportsResponse->assertOk()
            ->assertViewHas('counts', fn (array $counts): bool => $counts === [
                'all' => 3,
                'pending' => 2,
                'resolved' => 1,
            ])
            ->assertViewHas('selectedReport', fn (?Report $report): bool => $report?->is($pendingUserReport) ?? false)
            ->assertSee('Reports')
            ->assertSee('RP-0003')
            ->assertSee('Dimas Hakim')
            ->assertSee('Cordless drill')
            ->assertSee('Budi Santoso')
            ->assertSee('Unresponsive')
            ->assertSee('Open report')
            ->assertSee('Pending')
            ->assertSee('Resolved')
            ->assertSee('All');

        $this->get(route('admin.reports.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Dimas Hakim')
            ->assertSee('Cordless drill')
            ->assertDontSee('Misleading description')
            ->assertViewHas('selectedReport', fn (?Report $report): bool => $report?->is($pendingUserReport) ?? false);

        $this->get(route('admin.reports.index', ['status' => 'resolved']))
            ->assertOk()
            ->assertSee('Formal blazer')
            ->assertSee('Misleading description')
            ->assertDontSee('Dimas Hakim')
            ->assertViewHas('selectedReport', fn (?Report $report): bool => $report?->is($resolvedReport) ?? false);

        $this->get(route('admin.reports.index', ['status' => 'pending', 'report_id' => $pendingUserReport->id]))
            ->assertOk()
            ->assertSee('Dimas Hakim')
            ->assertSee('Unresponsive');
    }

    public function test_report_page_is_admin_only_and_handles_empty_and_invalid_filters(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('admin.reports.index'))
            ->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('No pending reports')
            ->assertSee('No report selected')
            ->assertViewHas('reports', fn ($reports): bool => $reports->total() === 0);

        $this->get('/admin/reports/unknown')->assertNotFound();

        $this->get(route('admin.reports.index', ['report_id' => 999]))
            ->assertNotFound();
    }

    public function test_admin_can_view_report_details_and_download_evidence(): void
    {
        $admin = $this->createAdmin();
        $reporter = User::factory()->create(['name' => 'Nadia Anisa']);
        $reporter->forceFill(['student_id' => '5027221088'])->save();
        $owner = User::factory()->create(['name' => 'Rizky Pratama']);
        $owner->forceFill(['student_id' => '5026231122'])->save();
        $listing = $this->createListing($owner, 'Cordless drill');
        $photo = $listing->photos()->create([
            'photo' => 'listing photo bytes',
            'position' => 0,
        ]);
        $report = $this->createReport(
            $reporter,
            null,
            $listing,
            'Item not as described',
            'Medium',
            'Pending',
            now(),
        );
        $evidence = 'report evidence bytes';
        $report->evidence_file = $evidence;
        $report->evidence_filename = 'drill-battery.png';
        $report->evidence_mime_type = 'image/png';
        $report->evidence_size = strlen($evidence);
        $report->save();

        $this->actingAs($admin)
            ->get(route('admin.reports.show', $report))
            ->assertOk()
            ->assertSee('Listing report: Cordless drill')
            ->assertSee('Item not as described')
            ->assertSee('Nadia Anisa')
            ->assertSee('5027221088')
            ->assertSee('Rizky Pratama')
            ->assertSee('5026231122')
            ->assertSee('Published')
            ->assertSee('drill-battery.png')
            ->assertSee(route('photos.show', $photo), false)
            ->assertSee('Remove listing')
            ->assertSee('Suspend owner');

        $download = $this->get(route('admin.reports.evidence', $report));

        $download->assertOk()
            ->assertDownload('drill-battery.png')
            ->assertHeader('Content-Type', 'application/octet-stream');
        $this->assertSame($evidence, $download->streamedContent());

        $this->actingAs(User::factory()->create())
            ->get(route('admin.reports.evidence', $report))
            ->assertForbidden();
    }

    public function test_dismissing_a_pending_report_resolves_and_audits_it_once(): void
    {
        $admin = $this->createAdmin();
        $reporter = User::factory()->create();
        $targetUser = User::factory()->create(['name' => 'Reported student']);
        $report = $this->createReport(
            $reporter,
            $targetUser,
            null,
            'Unresponsive',
            'Low',
            'Pending',
            now(),
        );

        $this->actingAs($admin)
            ->post(route('admin.reports.dismiss', $report))
            ->assertRedirect(route('admin.reports.show', $report));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'Resolved',
        ]);
        $this->assertDatabaseHas('admin_actions', [
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action_type' => 'Dismiss',
        ]);

        $this->post(route('admin.reports.dismiss', $report))
            ->assertRedirect(route('admin.reports.show', $report))
            ->assertSessionHas('error', 'This report has already been resolved.');

        $this->assertDatabaseCount('admin_actions', 1);
        $this->get(route('admin.reports.show', $report))
            ->assertOk()
            ->assertSee('Dismiss')
            ->assertSee($admin->name)
            ->assertDontSee('Dismiss report');
    }

    public function test_removing_a_reported_listing_resolves_and_audits_the_action(): void
    {
        $admin = $this->createAdmin();
        $reporter = User::factory()->create();
        $owner = User::factory()->create();
        $listing = $this->createListing($owner, 'Cordless drill');
        $report = $this->createReport(
            $reporter,
            null,
            $listing,
            'Dangerous item',
            'High',
            'Pending',
            now(),
        );

        $this->actingAs($admin)
            ->post(route('admin.reports.remove-listing', $report))
            ->assertRedirect(route('admin.reports.show', $report));

        $this->assertDatabaseHas('item_listings', [
            'id' => $listing->id,
            'listing_status' => 'Removed',
        ]);
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'Resolved',
        ]);
        $this->assertDatabaseHas('admin_actions', [
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action_type' => 'Remove listing',
        ]);
    }

    public function test_suspending_a_reported_user_resolves_and_audits_the_action(): void
    {
        $admin = $this->createAdmin();
        $reporter = User::factory()->create();
        $targetUser = User::factory()->create(['name' => 'Reported student']);
        $report = $this->createReport(
            $reporter,
            $targetUser,
            null,
            'Harassment',
            'High',
            'Pending',
            now(),
        );

        $this->actingAs($admin)
            ->get(route('admin.reports.show', $report))
            ->assertOk()
            ->assertSee('User report: Reported student')
            ->assertSee('Suspend account')
            ->assertDontSee('Remove listing');

        $this->post(route('admin.reports.suspend-user', $report))
            ->assertRedirect(route('admin.reports.show', $report));

        $this->assertDatabaseHas('users', [
            'id' => $targetUser->id,
            'account_status' => 'Suspended',
        ]);
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'Resolved',
        ]);
        $this->assertDatabaseHas('admin_actions', [
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action_type' => 'Suspend user',
        ]);
    }

    public function test_suspending_a_reported_listing_owner_resolves_and_audits_the_action(): void
    {
        $admin = $this->createAdmin();
        $reporter = User::factory()->create();
        $owner = User::factory()->create();
        $listing = $this->createListing($owner, 'Cordless drill');
        $report = $this->createReport(
            $reporter,
            null,
            $listing,
            'Misleading listing details',
            'Medium',
            'Pending',
            now(),
        );

        $this->actingAs($admin)
            ->post(route('admin.reports.suspend-user', $report))
            ->assertRedirect(route('admin.reports.show', $report));

        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
            'account_status' => 'Suspended',
        ]);
        $this->assertDatabaseHas('admin_actions', [
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action_type' => 'Suspend user',
        ]);
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'Resolved',
        ]);
    }

    public function test_admins_cannot_suspend_an_admin_target_through_a_report(): void
    {
        $admin = $this->createAdmin();
        $reporter = User::factory()->create();
        $targetAdmin = $this->createAdmin();
        $report = $this->createReport(
            $reporter,
            $targetAdmin,
            null,
            'Impersonation',
            'High',
            'Pending',
            now(),
        );

        $this->actingAs($admin)
            ->post(route('admin.reports.suspend-user', $report))
            ->assertForbidden();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'Pending',
        ]);
        $this->assertDatabaseCount('admin_actions', 0);
    }

    public function test_admin_can_view_removed_listing_photos_while_students_cannot(): void
    {
        $admin = $this->createAdmin();
        $listing = $this->createListing(User::factory()->create(), 'Removed camera', 'Removed');
        $photo = $listing->photos()->create([
            'photo' => 'listing photo bytes',
            'position' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('photos.show', $photo))
            ->assertOk();

        $this->actingAs(User::factory()->create())
            ->get(route('photos.show', $photo))
            ->assertNotFound();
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
            'description' => 'An item for a report dashboard test.',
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
        string $status,
        \DateTimeInterface $createdAt,
    ): Report {
        $report = new Report;
        $report->reporter_id = $reporter->id;
        $report->report_type = $targetAccount === null ? 'listing' : 'user';
        $report->reason = $reason;
        $report->description = 'Report details for '.$reason.'.';
        $report->severity = $severity;
        $report->status = $status;
        $report->target_account_id = $targetAccount?->id;
        $report->target_listing_id = $targetListing?->id;
        $report->created_at = $createdAt;
        $report->updated_at = $createdAt;
        $report->save();

        return $report;
    }
}
