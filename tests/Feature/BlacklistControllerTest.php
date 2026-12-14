<?php

namespace Tests\Feature;

use App\Models\BorrowerBlacklist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlacklistControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_their_blocked_borrowers_in_a_table(): void
    {
        $owner = User::factory()->create();
        $blockedUser = User::factory()->create(['name' => 'Fajar Nugroho']);
        $blockedUser->forceFill(['student_id' => '5025241066'])->save();
        $otherOwner = User::factory()->create();
        $otherBlockedUser = User::factory()->create(['name' => 'Other Borrower']);
        $this->createBlock($owner, $blockedUser, 'Did not show up at pickup twice and stopped replying.');
        $this->createBlock($otherOwner, $otherBlockedUser, 'Private reason for another owner.');

        $response = $this->actingAs($owner)->get(route('blacklist.index'));

        $response
            ->assertOk()
            ->assertSee('Blocked borrowers')
            ->assertSee('Students you have blocked cannot send requests for your items.')
            ->assertSee('Only you can see this list, and blocked students are not told.')
            ->assertSee('Name')
            ->assertSee('Reason')
            ->assertSee('Date blocked')
            ->assertSee('Fajar Nugroho')
            ->assertSee('FN')
            ->assertSee('5025241066')
            ->assertSee('Did not show up at pickup twice and stopped replying.')
            ->assertSee('20 Nov 2026')
            ->assertSee(route('blacklist.destroy', $blockedUser), false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('Unblock')
            ->assertDontSee('Other Borrower')
            ->assertDontSee('Private reason for another owner.');
    }

    public function test_empty_page_shows_a_styled_empty_state(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('blacklist.index'));

        $response
            ->assertOk()
            ->assertSee('Blocked borrowers')
            ->assertSee('No blocked borrowers')
            ->assertSee('Students you block from requesting your items will appear here.')
            ->assertDontSee('Unblock');
    }

    public function test_blocked_borrower_name_and_reason_are_escaped(): void
    {
        $owner = User::factory()->create();
        $blockedUser = User::factory()->create(['name' => '<script>alert(1)</script>']);
        $this->createBlock($owner, $blockedUser, '<img src=x onerror=alert(1)>');

        $response = $this->actingAs($owner)->get(route('blacklist.index'));

        $response
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_owner_can_unblock_a_borrower_from_the_list(): void
    {
        $owner = User::factory()->create();
        $blockedUser = User::factory()->create(['name' => 'Fajar Nugroho']);
        $this->createBlock($owner, $blockedUser, 'No show.');

        $response = $this->actingAs($owner)
            ->from(route('blacklist.index'))
            ->delete(route('blacklist.destroy', $blockedUser));

        $response
            ->assertRedirect(route('blacklist.index'))
            ->assertSessionHas('success', 'Fajar Nugroho has been removed from your blacklist.');
        $this->assertDatabaseMissing('borrower_blacklists', [
            'owner_id' => $owner->id,
            'blocked_user_id' => $blockedUser->id,
        ]);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get(route('blacklist.index'))->assertRedirect(route('login'));
    }

    private function createBlock(
        User $owner,
        User $blockedUser,
        string $reason,
        string $createdAt = '2026-11-20 12:00:00',
    ): BorrowerBlacklist {
        return BorrowerBlacklist::query()->create([
            'owner_id' => $owner->id,
            'blocked_user_id' => $blockedUser->id,
            'reason' => $reason,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
