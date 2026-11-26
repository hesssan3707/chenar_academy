<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMediaModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_picker_modal_excludes_admin_layout_and_shows_upload_and_file_size(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $media = Media::query()->create([
            'uploaded_by_user_id' => $admin->id,
            'disk' => 'public',
            'path' => 'media/sample.jpg',
            'original_name' => 'sample.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 2048,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.media.index', ['picker' => 1, 'field' => 'background_default_media_id']))
            ->assertOk()
            ->assertDontSee('admin-sidebar', false)
            ->assertDontSee('admin-topbar', false)
            ->assertSee('data-picker-upload-form', false)
            ->assertSee('2.0 KB')
            ->assertSee('data-media-delete="'.route('admin.media.destroy', $media->id).'"', false);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.media.index'))
            ->assertOk()
            ->assertSee('admin-sidebar', false)
            ->assertSee('2.0 KB')
            ->assertSee('data-media-delete="'.route('admin.media.destroy', $media->id).'"', false);
    }

    public function test_admin_can_upload_and_delete_media_via_json_api_including_physical_file(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $uploadResponse = $this->actingAs($admin, 'admin')
            ->postJson(route('admin.media.store'), [
                'disk' => 'public',
                'file' => UploadedFile::fake()->image('modal-upload.png', 100, 100),
            ]);

        $uploadResponse
            ->assertCreated()
            ->assertJsonPath('media.disk', 'public')
            ->assertJsonPath('media.is_image', true)
            ->assertJsonPath('media.is_public', true);

        $mediaId = (int) $uploadResponse->json('media.id');
        $media = Media::query()->findOrFail($mediaId);
        Storage::disk('public')->assertExists($media->path);

        $deleteResponse = $this->actingAs($admin, 'admin')
            ->deleteJson(route('admin.media.destroy', $media->id));

        $deleteResponse
            ->assertOk()
            ->assertJson([
                'deleted' => true,
                'id' => $mediaId,
            ]);

        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
        Storage::disk('public')->assertMissing($media->path);
    }
}
