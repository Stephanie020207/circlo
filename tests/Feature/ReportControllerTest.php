<?php

namespace Tests\Feature;

use App\Models\ItemListing;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_is_redirected_to_login_from_report_form(): void
    {
        $listing = $this->createListing(User::factory()->create());

        $this->get(route('reports.create', ['listing' => $listing, 'target' => 'owner']))
            ->assertRedirect(route('login'));
    }

    public function test_owner_report_form_shows_the_person_being_reported(): void
    {
        $owner = User::factory()->create(['name' => 'Rizky Pratama']);
        $owner->forceFill([
            'student_id' => '5026231122',
            'member_since' => '2025-03-01',
        ])->save();
        $listing = $this->createListing($owner);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('reports.create', ['listing' => $listing, 'target' => 'owner']));

        $response
            ->assertOk()
            ->assertSee('Report a person')
            ->assertSee('Back to item')
            ->assertSee('You are reporting this person')
            ->assertSee('Rizky Pratama')
            ->assertSee('5026231122')
            ->assertSee('Member since Mar 2025')
            ->assertSee('Choose a reason')
            ->assertSee('What happened')
            ->assertSee('Attach file')
            ->assertSee('Photos or screenshots. PNG, JPG or PDF, up to 10 MB.')
            ->assertSee('Submit report');
    }

    public function test_listing_detail_links_to_both_report_forms(): void
    {
        $listing = $this->createListing(User::factory()->create());

        $response = $this->actingAs(User::factory()->create())
            ->get(route('explore.show', $listing));

        $response
            ->assertOk()
            ->assertSee(route('reports.create', ['listing' => $listing, 'target' => 'listing']), false)
            ->assertSee(route('reports.create', ['listing' => $listing, 'target' => 'owner']), false)
            ->assertSee('Report listing')
            ->assertSee('Report owner');
    }

    public function test_listing_report_form_shows_listing_and_escapes_listing_and_owner_text(): void
    {
        $owner = User::factory()->create(['name' => '<img src=x onerror=alert(1)>']);
        $listing = $this->createListing($owner, '<script>alert(1)</script>', true);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('reports.create', ['listing' => $listing, 'target' => 'listing']));

        $response
            ->assertOk()
            ->assertSee('Report listing')
            ->assertSee('You are reporting this listing')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('Listed by');
    }

    public function test_owner_report_submission_targets_the_listing_owner(): void
    {
        $reporter = User::factory()->create();
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);

        $response = $this->actingAs($reporter)->post(
            route('reports.store', ['listing' => $listing, 'target' => 'owner']),
            [
                'reason' => 'Harassment or bullying',
                'description' => 'The owner sent repeated abusive messages.',
                'target_account_id' => $reporter->id,
                'target_listing_id' => $listing->id,
                'report_type' => 'listing',
            ],
        );

        $response->assertRedirect(route('explore.show', $listing));
        $this->assertDatabaseHas('reports', [
            'reporter_id' => $reporter->id,
            'report_type' => 'user',
            'reason' => 'Harassment or bullying',
            'description' => 'The owner sent repeated abusive messages.',
            'target_account_id' => $owner->id,
            'target_listing_id' => null,
            'status' => 'Pending',
        ]);
        $this->assertDatabaseCount('reports', 1);
    }

    public function test_listing_report_submission_saves_optional_evidence(): void
    {
        $reporter = User::factory()->create();
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);
        $evidence = UploadedFile::fake()->image('evidence.png', 1, 1);

        $response = $this->actingAs($reporter)->post(
            route('reports.store', ['listing' => $listing, 'target' => 'listing']),
            [
                'reason' => 'Prohibited or dangerous item',
                'description' => 'This listing offers a prohibited item.',
                'evidence_file' => $evidence,
            ],
        );

        $response->assertRedirect(route('explore.show', $listing));
        $report = Report::query()->firstOrFail();
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'reporter_id' => $reporter->id,
            'report_type' => 'listing',
            'target_account_id' => null,
            'target_listing_id' => $listing->id,
            'reason' => 'Prohibited or dangerous item',
            'evidence_filename' => 'evidence.png',
            'evidence_mime_type' => 'image/png',
            'evidence_size' => $evidence->getSize(),
        ]);

        $storedEvidence = DB::table('reports')->where('id', $report->id)->value('evidence_file');
        if (is_resource($storedEvidence)) {
            rewind($storedEvidence);
            $storedEvidence = stream_get_contents($storedEvidence);
        }

        $this->assertSame(file_get_contents($evidence->getPathname()), $storedEvidence);
    }

    public function test_missing_required_report_fields_return_field_errors(): void
    {
        $listing = $this->createListing(User::factory()->create());

        $response = $this->actingAs(User::factory()->create())
            ->from(route('reports.create', ['listing' => $listing, 'target' => 'listing']))
            ->post(route('reports.store', ['listing' => $listing, 'target' => 'listing']));

        $response
            ->assertRedirect(route('reports.create', ['listing' => $listing, 'target' => 'listing']))
            ->assertInvalid([
                'reason' => 'Choose a reason.',
                'description' => 'Tell us what happened.',
            ]);
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_invalid_report_reason_is_rejected(): void
    {
        $listing = $this->createListing(User::factory()->create());

        $response = $this->actingAs(User::factory()->create())
            ->from(route('reports.create', ['listing' => $listing, 'target' => 'listing']))
            ->post(route('reports.store', ['listing' => $listing, 'target' => 'listing']), [
                'reason' => 'Some other reason',
                'description' => 'A detailed account of what happened.',
            ]);

        $response->assertInvalid(['reason' => 'Choose a valid reason.']);
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_unsupported_evidence_type_is_rejected(): void
    {
        $listing = $this->createListing(User::factory()->create());

        $response = $this->actingAs(User::factory()->create())
            ->from(route('reports.create', ['listing' => $listing, 'target' => 'listing']))
            ->post(route('reports.store', ['listing' => $listing, 'target' => 'listing']), [
                'reason' => 'Other',
                'description' => 'A detailed account of what happened.',
                'evidence_file' => UploadedFile::fake()->createWithContent('evidence.txt', 'plain text'),
            ]);

        $response->assertInvalid([
            'evidence_file' => 'Evidence must be a PNG, JPG, or PDF file.',
        ]);
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_evidence_over_ten_megabytes_is_rejected(): void
    {
        $listing = $this->createListing(User::factory()->create());

        $response = $this->actingAs(User::factory()->create())
            ->from(route('reports.create', ['listing' => $listing, 'target' => 'listing']))
            ->post(route('reports.store', ['listing' => $listing, 'target' => 'listing']), [
                'reason' => 'Other',
                'description' => 'A detailed account of what happened.',
                'evidence_file' => UploadedFile::fake()->create('evidence.pdf', 10241, 'application/pdf'),
            ]);

        $response->assertInvalid([
            'evidence_file' => 'Evidence must be 10 MB or smaller.',
        ]);
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_user_cannot_report_their_own_listing_or_themselves(): void
    {
        $owner = User::factory()->create();
        $listing = $this->createListing($owner);

        $this->actingAs($owner)
            ->get(route('reports.create', ['listing' => $listing, 'target' => 'owner']))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('reports.store', ['listing' => $listing, 'target' => 'listing']))
            ->assertForbidden();

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_draft_listing_cannot_be_reported(): void
    {
        $listing = $this->createListing(User::factory()->create());
        $listing->listing_status = 'Draft';
        $listing->save();
        $reporter = User::factory()->create();

        $this->actingAs($reporter)
            ->get(route('reports.create', ['listing' => $listing, 'target' => 'listing']))
            ->assertNotFound();

        $this->actingAs($reporter)
            ->post(route('reports.store', ['listing' => $listing, 'target' => 'listing']), [
                'reason' => 'Other',
                'description' => 'A detailed account of what happened.',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('reports', 0);
    }

    private function createListing(User $owner, string $itemName = 'Cordless drill', bool $withPhoto = false): ItemListing
    {
        $now = now();
        $categoryId = DB::table('categories')->insertGetId([
            'category_name' => 'Tools',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $listingTypeId = DB::table('listing_types')->insertGetId([
            'type_name' => 'Lending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $listing = new ItemListing([
            'category_id' => $categoryId,
            'listing_type_id' => $listingTypeId,
            'item_name' => $itemName,
            'description' => 'A cordless drill in good condition.',
            'condition' => 'Good',
            'price_per_day' => 0,
            'pickup_location' => 'Campus Library',
            'availability' => 'Available',
            'listing_status' => 'Published',
        ]);
        $listing->owner_id = $owner->id;
        $listing->save();

        if ($withPhoto) {
            $listing->photos()->create(['photo' => 'sample listing photo', 'position' => 0]);
        }

        return $listing;
    }
}
