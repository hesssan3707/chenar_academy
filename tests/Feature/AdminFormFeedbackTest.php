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

    public function test_admin_success_flash_displays_only_descriptive_message_above_form(): void
    {
        $this->seed(\Database\Seeders\CategoryTypeSeeder::class);

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $noteTypeId = (int) \App\Models\CategoryType::query()->where('key', 'note')->value('id');

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.categories.store'), [
                'category_type_id' => $noteTypeId,
                'parent_id' => null,
                'title' => 'Descriptive Flash Category',
                'description' => '',
                'is_active' => '1',
                'sort_order' => 0,
            ]);

        $response->assertRedirect();

        $this->followRedirects($response)
            ->assertOk()
            ->assertSee('دسته‌بندی با موفقیت ایجاد شد.')
            ->assertDontSee('ایجاد موفق');
    }

    public function test_admin_can_remove_saved_cover_image_across_sections(): void
    {
        Storage::fake('public');
        $this->seed(\Database\Seeders\CategoryTypeSeeder::class);

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $media = \App\Models\Media::query()->create([
            'disk' => 'public',
            'path' => 'uploads/covers/test.jpg',
            'original_name' => 'test.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 123,
        ]);

        // 1. Category
        $noteTypeId = (int) \App\Models\CategoryType::query()->where('key', 'note')->value('id');
        $category = Category::query()->create([
            'category_type_id' => $noteTypeId,
            'title' => 'Category With Cover',
            'slug' => 'category-with-cover',
            'cover_media_id' => $media->id,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.categories.edit', $category->id))
            ->assertOk()
            ->assertSee('name="remove_cover_image"', false)
            ->assertSee('حذف تصویر');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.categories.update', $category->id), [
                'category_type_id' => $noteTypeId,
                'title' => 'Category With Cover',
                'is_active' => '1',
                'sort_order' => 0,
                'remove_cover_image' => '1',
            ])
            ->assertRedirect(route('admin.categories.edit', $category->id));

        $this->assertNull($category->fresh()->cover_media_id);

        // 2. Post
        $post = \App\Models\Post::query()->create([
            'author_user_id' => $admin->id,
            'title' => 'Post With Cover',
            'slug' => 'post-with-cover',
            'body' => '<p>Body</p>',
            'status' => 'draft',
            'cover_media_id' => $media->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.posts.edit', $post->id))
            ->assertOk()
            ->assertSee('name="remove_cover_image"', false);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.posts.update', $post->id), [
                'title' => 'Post With Cover',
                'body' => '<p>Body</p>',
                'status' => 'draft',
                'remove_cover_image' => '1',
            ])
            ->assertRedirect(route('admin.posts.edit', $post->id));

        $this->assertNull($post->fresh()->cover_media_id);

        // 3. Course, Booklet, Video
        $institution = Category::query()->create([
            'type' => 'institution',
            'title' => 'Test Inst',
            'slug' => 'test-inst',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $courseCat = Category::query()->create([
            'type' => 'course',
            'parent_id' => $institution->id,
            'title' => 'Course Cat',
            'slug' => 'course-cat',
            'is_active' => true,
            'sort_order' => 0,
        ]);
        $courseProduct = \App\Models\Product::query()->create([
            'type' => 'course',
            'title' => 'Course With Cover',
            'slug' => 'course-with-cover',
            'status' => 'draft',
            'base_price' => 1000,
            'currency' => 'IRR',
            'thumbnail_media_id' => $media->id,
            'institution_category_id' => $institution->id,
        ]);
        $courseProduct->categories()->attach($courseCat->id);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.courses.update', $courseProduct->id), [
                'title' => 'Course With Cover',
                'institution_category_id' => $institution->id,
                'category_id' => $courseCat->id,
                'base_price' => 1000,
                'intent' => 'save',
                'remove_cover_image' => '1',
            ])
            ->assertRedirect(route('admin.courses.edit', $courseProduct->id));

        $this->assertNull($courseProduct->fresh()->thumbnail_media_id);

        $videoCat = Category::query()->create([
            'type' => 'video',
            'parent_id' => $institution->id,
            'title' => 'Video Cat',
            'slug' => 'video-cat',
            'is_active' => true,
            'sort_order' => 0,
        ]);
        $videoProduct = \App\Models\Product::query()->create([
            'type' => 'video',
            'title' => 'Video With Cover',
            'slug' => 'video-with-cover',
            'status' => 'draft',
            'base_price' => 1000,
            'currency' => 'IRR',
            'thumbnail_media_id' => $media->id,
            'institution_category_id' => $institution->id,
        ]);
        $videoProduct->categories()->attach($videoCat->id);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.videos.update', $videoProduct->id), [
                'title' => 'Video With Cover',
                'institution_category_id' => $institution->id,
                'category_id' => $videoCat->id,
                'base_price' => 1000,
                'intent' => 'save',
                'remove_cover_image' => '1',
            ])
            ->assertRedirect(route('admin.videos.edit', $videoProduct->id));

        $this->assertNull($videoProduct->fresh()->thumbnail_media_id);

        // 4. Settings backgrounds
        $siteTheme = app('theme')->available()[0];
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), [
                'theme' => $siteTheme,
                'background_default_media_id' => $media->id,
                'background_home_media_id' => $media->id,
            ])
            ->assertRedirect(route('admin.settings.index'));

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update'), [
                'theme' => $siteTheme,
                'background_default_media_id' => '',
                'background_home_media_id' => '',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $bgSetting = \App\Models\Setting::query()->where('key', 'ui.backgrounds')->first();
        $this->assertNull($bgSetting->value['default_media_id'] ?? null);
        $this->assertNull($bgSetting->value['home_media_id'] ?? null);
    }
}
