<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminCategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_categories_and_open_add_and_edit_dialogs(): void
    {
        $admin = $this->createAdmin();
        $categoryId = DB::table('categories')->insertGetId([
            'category_name' => 'Books',
            'description' => 'Textbooks and course readers.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Categories')
            ->assertSee('Students choose one category for each listing.')
            ->assertSee('Books')
            ->assertSee('Textbooks and course readers.')
            ->assertSee('Add category')
            ->assertSee('Edit category')
            ->assertSee('data-update-url="'.route('admin.categories.update', $categoryId).'"', false)
            ->assertSee('id="add-category-dialog"', false)
            ->assertSee('id="edit-category-dialog"', false)
            ->assertSee('Delete Books');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.categories.index'))
            ->assertForbidden();
    }

    public function test_admin_can_add_a_category(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                '_category_context' => 'create',
                'category_name' => 'Music',
                'description' => 'Instruments and audio gear.',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('success', 'Category added.');

        $this->assertDatabaseHas('categories', [
            'category_name' => 'Music',
            'description' => 'Instruments and audio gear.',
        ]);
    }

    public function test_duplicate_edit_reopens_the_edit_dialog_with_the_validation_error(): void
    {
        $admin = $this->createAdmin();
        DB::table('categories')->insert([
            [
                'category_name' => 'Books',
                'description' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_name' => 'Music',
                'description' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $musicId = (int) DB::table('categories')->where('category_name', 'Music')->value('id');

        $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->followingRedirects()
            ->put(route('admin.categories.update', $musicId), [
                '_category_context' => 'edit',
                '_category_id' => $musicId,
                'category_name' => 'Books',
                'description' => 'Updated description',
            ])
            ->assertOk()
            ->assertSee('A category with this name already exists.')
            ->assertSee('document.getElementById(\'edit-category-dialog\').showModal();', false)
            ->assertSee('value="Books"', false);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }
}
