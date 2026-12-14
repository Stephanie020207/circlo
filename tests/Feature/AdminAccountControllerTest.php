<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccountControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_accounts_and_filter_students_by_status(): void
    {
        $admin = $this->createAdmin();
        $admin->forceFill(['student_id' => 'ADM-001'])->save();

        $active = User::factory()->create(['name' => 'Alya Putri']);
        $active->forceFill(['student_id' => '50270001'])->save();

        $suspended = User::factory()->create(['name' => 'Budi Santoso']);
        $suspended->forceFill([
            'student_id' => '50270002',
            'account_status' => 'Suspended',
        ])->save();

        $removed = User::factory()->create(['name' => 'Citra Dewi']);
        $removed->forceFill([
            'student_id' => '50270003',
            'account_status' => 'Removed',
        ])->save();

        $this->actingAs($admin)
            ->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertSee('Accounts')
            ->assertSee('ADM-001')
            ->assertSee('Admin')
            ->assertSee('Alya Putri')
            ->assertSee('Suspend')
            ->assertSee(route('admin.accounts.suspend', $active), false)
            ->assertSee('Reactivate')
            ->assertSee(route('admin.accounts.reactivate', $suspended), false)
            ->assertSee('Closed')
            ->assertDontSee(route('admin.accounts.remove', $admin), false);

        $this->get(route('admin.accounts.index', ['q' => 'ALYA']))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertDontSee('Budi Santoso');

        $this->get(route('admin.accounts.index', ['status' => 'Suspended']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Alya Putri')
            ->assertDontSee('ADM-001');

        $this->get(route('admin.accounts.index', ['q' => '50270003']))
            ->assertOk()
            ->assertSee('Citra Dewi')
            ->assertDontSee('Alya Putri');
    }

    public function test_admin_can_reactivate_only_suspended_accounts(): void
    {
        $admin = $this->createAdmin();
        $suspended = User::factory()->create();
        $suspended->forceFill(['account_status' => 'Suspended'])->save();

        $this->actingAs($admin)
            ->post(route('admin.accounts.reactivate', $suspended))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $suspended->id,
            'account_status' => 'Active',
        ]);

        $this->post(route('admin.accounts.reactivate', $suspended))
            ->assertSessionHas('error');

        $this->post(route('admin.accounts.reactivate', $admin))->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.accounts.reactivate', $suspended))
            ->assertForbidden();
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }
}
