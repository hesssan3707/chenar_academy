<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactSubmissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_general_contact_submission_is_saved_without_changing_existing_fields(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('name="category"', false)
            ->assertSee('name="contact"', false)
            ->assertSeeInOrder([
                'درخواست همکاری',
                'گزارش مشکل',
                'پرسش یا پیام عمومی',
            ])
            ->assertSee('value="collaboration" selected', false)
            ->assertSee('به نظر شما چگونه می‌توانیم همکاری کنیم؟ تیم ما پیشنهاد شما را بررسی می‌کند و پس از آن با شما تماس می‌گیرد.')
            ->assertDontSee('Message type')
            ->assertDontSee('Collaboration Request')
            ->assertDontSee('Report an Issue')
            ->assertDontSee('General Inquiry or Message');

        $this->post(route('contact.submit'), [
            'category' => 'general',
            'name' => 'علی علوی',
            'contact' => 'ali@example.com',
            'message' => 'پرسشی درباره دوره‌ها دارم.',
        ])->assertRedirect(route('contact'))
            ->assertSessionHas('toast');

        $this->assertDatabaseHas('contact_messages', [
            'category' => 'general',
            'name' => 'علی علوی',
            'contact' => 'ali@example.com',
            'message' => 'پرسشی درباره دوره‌ها دارم.',
        ]);
    }

    public function test_missing_category_uses_collaboration_as_the_default(): void
    {
        $this->post(route('contact.submit'), [
            'name' => 'سارا رضایی',
            'contact' => '09123456789',
            'message' => 'پیشنهاد همکاری.',
        ])->assertRedirect(route('contact'));

        $this->assertDatabaseHas('contact_messages', [
            'category' => 'collaboration',
            'contact' => '09123456789',
        ]);
    }

    public function test_contact_ajax_submission_returns_json_after_saving(): void
    {
        $this->postJson(route('contact.submit'), [
            'category' => 'general',
            'name' => 'علی علوی',
            'contact' => 'ali@example.com',
            'message' => 'پیام آزمایشی',
        ])->assertCreated()
            ->assertJson([
                'ok' => true,
                'message' => 'پیام شما با موفقیت ثبت شد.',
            ]);

        $this->assertDatabaseHas('contact_messages', [
            'category' => 'general',
            'message' => 'پیام آزمایشی',
        ]);
    }

    public function test_contact_ajax_submission_returns_validation_errors_with_a_client_error_status(): void
    {
        $this->postJson(route('contact.submit'), [
            'category' => 'collaboration',
            'name' => 'سارا رضایی',
            'contact' => 'sara@example.com',
            'message' => 'پیشنهاد همکاری.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['contact']);

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_collaboration_submission_requires_a_phone_number(): void
    {
        $this->from(route('contact'))->post(route('contact.submit'), [
            'category' => 'collaboration',
            'name' => 'سارا رضایی',
            'contact' => 'sara@example.com',
            'message' => 'پیشنهاد همکاری در تولید محتوا.',
        ])->assertRedirect(route('contact'))
            ->assertSessionHasErrors('contact');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_collaboration_submission_is_saved_and_distinguishable_in_admin(): void
    {
        $this->post(route('contact.submit'), [
            'category' => 'collaboration',
            'name' => 'سارا رضایی',
            'contact' => '09123456789',
            'message' => 'پیشنهاد همکاری در تولید محتوا.',
        ])->assertRedirect(route('contact'));

        $collaboration = ContactMessage::query()->where('category', 'collaboration')->firstOrFail();
        $this->assertSame(1, $collaboration->id);
        ContactMessage::query()->create([
            'category' => 'general',
            'name' => 'علی علوی',
            'contact' => 'ali@example.com',
            'message' => 'پرسشی درباره دوره‌ها دارم.',
        ]);
        ContactMessage::query()->create([
            'category' => 'issue',
            'name' => 'مینا محمدی',
            'contact' => '09121112222',
            'message' => 'گزارش یک مشکل.',
        ]);

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact-messages.index'))
            ->assertOk()
            ->assertSee('درخواست همکاری')
            ->assertSee('پیام عمومی')
            ->assertSee('گزارش مشکل')
            ->assertSee($collaboration->name)
            ->assertSee($collaboration->contact)
            ->assertSee('contact-message-row--unread')
            ->assertSee('data-contact-message-open', false)
            ->assertSee('data-contact-message-modal', false)
            ->assertSee('data-contact-message-flag-form', false)
            ->assertSee('data-contact-message-sender-name', false)
            ->assertSee('data-contact-message-sender-contact', false)
            ->assertDontSee('<th>وضعیت</th>', false)
            ->assertDontSee('وضعیت خواندن')
            ->assertSee('data-unread-contact-messages-badge', false)
            ->assertSee('>3</span>', false);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact-messages.index', ['category' => 'collaboration']))
            ->assertOk()
            ->assertSee($collaboration->message)
            ->assertDontSee('پرسشی درباره دوره‌ها دارم.');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact-messages.index', ['category' => 'issue']))
            ->assertOk()
            ->assertSee('گزارش یک مشکل.')
            ->assertDontSee($collaboration->message);

        $this->actingAs($admin, 'admin')
            ->patchJson(route('admin.contact-messages.read-status', $collaboration->id), [
                'is_read' => true,
            ])->assertOk()->assertJson([
                'ok' => true,
                'is_read' => true,
                'unread_count' => 2,
            ]);

        $this->assertDatabaseHas('contact_messages', [
            'id' => $collaboration->id,
            'is_read' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->patchJson(route('admin.contact-messages.read-status', $collaboration->id), [
                'is_read' => false,
            ])->assertOk()->assertJson([
                'ok' => true,
                'is_read' => false,
                'unread_count' => 3,
            ]);

        $this->assertDatabaseHas('contact_messages', [
            'id' => $collaboration->id,
            'is_read' => false,
        ]);

        $this->actingAs($admin, 'admin')
            ->patchJson(route('admin.contact-messages.flag-status', $collaboration->id), [
                'is_flagged' => true,
            ])->assertOk()->assertJson([
                'ok' => true,
                'is_flagged' => true,
            ]);

        $this->assertDatabaseHas('contact_messages', [
            'id' => $collaboration->id,
            'is_read' => false,
            'is_flagged' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact-messages.index', ['flagged' => 1]))
            ->assertOk()
            ->assertSee($collaboration->name)
            ->assertDontSee('ali@example.com')
            ->assertDontSee('مینا محمدی');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact-messages.index', ['category' => 'collaboration', 'flagged' => 1]))
            ->assertOk()
            ->assertSee($collaboration->name)
            ->assertDontSee('ali@example.com');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact-messages.index', ['category' => 'general', 'flagged' => 1]))
            ->assertOk()
            ->assertDontSee($collaboration->name);

        $this->actingAs($admin, 'admin')
            ->patchJson(route('admin.contact-messages.flag-status', $collaboration->id), [
                'is_flagged' => false,
            ])->assertOk()->assertJson([
                'ok' => true,
                'is_flagged' => false,
            ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact-messages.index', ['flagged' => 1]))
            ->assertOk()
            ->assertDontSee($collaboration->name);
    }

    public function test_admin_contact_message_preview_is_truncated_and_full_details_are_available_in_the_modal(): void
    {
        $messageText = str_repeat('متن پیام طولانی برای آزمون نمایش. ', 8);
        $message = ContactMessage::query()->create([
            'category' => 'general',
            'name' => 'نام فرستنده',
            'contact' => '09123456789',
            'message' => $messageText,
        ]);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.contact-messages.index'))
            ->assertOk()
            ->assertSee(\Illuminate\Support\Str::limit($messageText, 100, '...'))
            ->assertSee($messageText)
            ->assertSee($message->name)
            ->assertSee($message->contact)
            ->assertSee('data-contact-message-text', false);
    }

    public function test_admin_sidebar_contact_message_badge_tracks_unread_count_and_hides_when_zero(): void
    {
        $unreadMessage = ContactMessage::query()->create([
            'category' => 'general',
            'name' => 'پیام خوانده‌نشده',
            'contact' => '09123456789',
            'message' => 'محتوای پیام خوانده‌نشده.',
        ]);
        ContactMessage::query()->create([
            'category' => 'general',
            'name' => 'پیام خوانده‌شده',
            'contact' => '09123456789',
            'message' => 'محتوای پیام خوانده‌شده.',
            'is_read' => true,
        ]);

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-unread-contact-messages-badge', false)
            ->assertSee('>1</span>', false);

        $unreadMessage->update(['is_read' => true]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-unread-contact-messages-badge', false)
            ->assertSee('hidden >0</span>', false);
    }

    public function test_contact_message_pagination_preserves_active_filters(): void
    {
        foreach (range(1, 41) as $index) {
            ContactMessage::query()->create([
                'category' => 'general',
                'name' => 'فرستنده '.$index,
                'contact' => '09123456789',
                'message' => 'پیام '.$index,
                'is_flagged' => true,
            ]);
        }

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::create(['name' => 'admin'])->id);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.contact-messages.index', ['category' => 'general', 'flagged' => 1]))
            ->assertOk()
            ->assertSee('category=general', false)
            ->assertSee('flagged=1', false)
            ->assertSee('page=2', false);

        $response->assertViewHas('messages', fn ($messages) => $messages->count() === 40 && $messages->total() === 41);
    }
}
