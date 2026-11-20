<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminFormFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_form_redirects_receive_default_success_toast(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $institution = Category::query()->create([
            'type' => 'institution',
            'parent_id' => null,
            'title' => 'Feedback University',
            'slug' => 'feedback-university',
            'icon_key' => 'university',
            'description' => null,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $category = Category::query()->create([
            'type' => 'note',
            'parent_id' => $institution->id,
            'title' => 'Feedback Notes',
            'slug' => 'feedback-notes',
            'icon_key' => 'note',
            'description' => null,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.booklets.store'), [
            'title' => 'Feedback Booklet',
            'excerpt' => 'Intro',
            'institution_category_id' => $institution->id,
            'category_id' => $category->id,
            'status' => 'draft',
            'base_price' => 1000,
            'booklet_file' => UploadedFile::fake()->create('feedback.pdf', 200, 'application/pdf'),
        ]);

        $response
            ->assertRedirect()
            ->assertSessionHas('toast', fn ($toast) => is_array($toast)
                && ($toast['type'] ?? null) === 'success'
                && ($toast['message'] ?? null) === 'اطلاعات با موفقیت ثبت شد.');
    }

    public function test_admin_layout_renders_shared_error_summary_after_validation_failure(): void
    {
        $this->seed(\Database\Seeders\CategoryTypeSeeder::class);

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $noteTypeId = (int) \App\Models\CategoryType::query()->where('key', 'note')->value('id');

        Category::query()->create([
            'category_type_id' => $noteTypeId,
            'parent_id' => null,
            'title' => 'Duplicate Title',
            'slug' => 'duplicate-title',
            'icon_key' => null,
            'description' => null,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.categories.create'))
            ->post(route('admin.categories.store'), [
                'category_type_id' => $noteTypeId,
                'parent_id' => null,
                'title' => 'Duplicate Title',
                'description' => '',
                'is_active' => '1',
                'sort_order' => 0,
            ]);

        $response->assertRedirect(route('admin.categories.create'));

        $this->followRedirects($response)
            ->assertSee('ثبت فرم با خطا روبه‌رو شد.')
            ->assertSee('عنوان دسته‌بندی تکراری است.');
    }
}
