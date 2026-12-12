<?php

namespace Tests\Feature\Api\V1;

use App\Filament\Pages\AdminProMail as AdminProMailPage;
use App\Models\AdminProAssignment;
use App\Models\AdminProMailCheckpoint;
use App\Models\MobilePushDevice;
use App\Models\User;
use App\Services\AdminProMailAccessService;
use App\Services\AdminProMailboxService;
use App\Services\FcmPushService;
use App\Services\MailTranslationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\TestCase;

class AdminProMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_mailbox_is_available_to_admin_pro_and_explicitly_granted_users(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        $ordinaryAdmin = User::factory()->create(['role' => 'admin']);
        $editor = User::factory()->create(['role' => 'editor']);
        AdminProAssignment::transferTo($adminPro);
        app(AdminProMailAccessService::class)->setAccess($adminPro, $editor, true);

        $this->mock(AdminProMailboxService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('status')->twice()->andReturn([
                'address' => 'post@omc.pl.ua',
                'configured' => true,
            ]);
            $mock->shouldReceive('folders')->twice()->andReturn([]);
        });

        Sanctum::actingAs($ordinaryAdmin);
        $this->getJson('/api/v1/admin-pro/mail/status')->assertForbidden();
        $this->getJson('/api/v1/admin-pro/mail/messages')->assertForbidden();
        $this->getJson('/api/v1/admin-pro/mail/messages/1')->assertForbidden();
        $this->postJson('/api/v1/admin-pro/mail/messages', [])->assertForbidden();
        $this->patchJson('/api/v1/admin-pro/mail/messages/1', [])->assertForbidden();
        $this->deleteJson('/api/v1/admin-pro/mail/messages/1')->assertForbidden();

        Sanctum::actingAs($adminPro);
        $this->getJson('/api/v1/admin-pro/mail/status')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.address', 'post@omc.pl.ua')
            ->assertJsonPath('data.configured', true);

        Sanctum::actingAs($editor);
        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.mail_access', true);
        $this->getJson('/api/v1/admin-pro/mail/status')->assertOk();

        $this->expectException(AuthorizationException::class);
        app(AdminProMailAccessService::class)->setAccess($ordinaryAdmin, $editor, false);
    }

    public function test_admin_pro_can_read_and_send_without_logging_message_content(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);
        $secretSubject = 'Конфіденційна тема';
        $secretBody = 'Текст, якого не має бути в журналі.';

        $this->mock(AdminProMailboxService::class, function (MockInterface $mock) use ($secretSubject, $secretBody): void {
            $mock->shouldReceive('messages')->once()->with(1, 30, null, 'inbox', 'all')->andReturn([
                'data' => [[
                    'uid' => 7,
                    'subject' => 'Вхідний лист',
                    'from_name' => 'Apple',
                    'from_address' => 'noreply@apple.com',
                    'date' => now()->toAtomString(),
                    'read' => false,
                    'flagged' => false,
                    'folder' => 'inbox',
                ]],
                'meta' => ['current_page' => 1, 'per_page' => 30, 'total' => 1, 'last_page' => 1],
            ]);
            $mock->shouldReceive('send')
                ->once()
                ->with(['receiver@example.com'], $secretSubject, $secretBody);
        });

        Sanctum::actingAs($adminPro);
        $this->getJson('/api/v1/admin-pro/mail/messages')
            ->assertOk()
            ->assertJsonPath('data.0.uid', 7);
        $this->postJson('/api/v1/admin-pro/mail/messages', [
            'to' => ['receiver@example.com'],
            'subject' => $secretSubject,
            'body' => $secretBody,
        ])->assertCreated();

        $this->assertDatabaseHas('system_logs', [
            'action' => 'admin_pro_mail_send',
            'description' => 'Користувач із поштовим доступом надіслав лист через post@omc.pl.ua.',
        ]);
        $this->assertDatabaseMissing('system_logs', ['description' => $secretSubject]);
        $this->assertDatabaseMissing('system_logs', ['description' => $secretBody]);
    }

    public function test_web_mail_page_is_restricted_and_renders_its_responsive_layout(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        $ordinaryAdmin = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);

        $this->actingAs($ordinaryAdmin)
            ->get('/admin/admin-pro-mail')
            ->assertForbidden();

        $this->mock(AdminProMailboxService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('configured')->once()->andReturn(true);
            $mock->shouldReceive('folders')->once()->andReturn([
                ['key' => 'inbox', 'label' => 'Вхідні', 'total' => 0, 'unread' => 0],
                ['key' => 'archive', 'label' => 'Архів', 'total' => 0, 'unread' => 0],
                ['key' => 'spam', 'label' => 'Спам', 'total' => 0, 'unread' => 0],
                ['key' => 'trash', 'label' => 'Видалені', 'total' => 0, 'unread' => 0],
            ]);
            $mock->shouldReceive('messages')->once()->with(1, 30, '', 'inbox', 'all')->andReturn([
                'data' => [],
                'meta' => ['current_page' => 1, 'per_page' => 30, 'total' => 0, 'last_page' => 1],
            ]);
        });

        $this->actingAs($adminPro)
            ->get('/admin/admin-pro-mail')
            ->assertOk()
            ->assertSee('post@omc.pl.ua')
            ->assertSee('omc-mail__layout', false)
            ->assertSee('Вхідні')
            ->assertSee('Архів')
            ->assertSee('Спам')
            ->assertSee('Видалені')
            ->assertSee('Увімкнути сповіщення')
            ->assertSee('omc-mail__mailbox', false)
            ->assertSee('omc-mail__mobile-back', false)
            ->assertSee('has-open-message', false)
            ->assertSee('@media (max-width: 640px)', false);
    }

    public function test_web_mail_opens_a_message_in_the_mobile_reader_and_returns_to_the_list(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);

        $this->mock(AdminProMailboxService::class, function (MockInterface $mock): void {
            $folders = [
                ['key' => 'inbox', 'label' => 'Вхідні', 'total' => 1, 'unread' => 1],
                ['key' => 'archive', 'label' => 'Архів', 'total' => 0, 'unread' => 0],
                ['key' => 'spam', 'label' => 'Спам', 'total' => 0, 'unread' => 0],
                ['key' => 'trash', 'label' => 'Видалені', 'total' => 0, 'unread' => 0],
            ];
            $messages = [
                'data' => [[
                    'uid' => 7,
                    'subject' => 'Перевірка Apple',
                    'from_name' => 'Apple Developer',
                    'from_address' => 'developer@email.apple.com',
                    'date' => now()->toAtomString(),
                    'read' => false,
                    'flagged' => false,
                    'folder' => 'inbox',
                ]],
                'meta' => ['current_page' => 1, 'per_page' => 30, 'total' => 1, 'last_page' => 1],
            ];

            $mock->shouldReceive('configured')->twice()->andReturn(true);
            $mock->shouldReceive('folders')->twice()->andReturn($folders);
            $mock->shouldReceive('messages')->twice()->with(1, 30, '', 'inbox', 'all')->andReturn($messages);
            $mock->shouldReceive('message')->once()->with(7, 'inbox')->andReturn([
                ...$messages['data'][0],
                'read' => true,
                'body' => 'Текст листа для мобільного перегляду.',
                'links' => [],
            ]);
        });

        $this->actingAs($adminPro);

        Livewire::test(AdminProMailPage::class)
            ->assertSee('Перевірка Apple')
            ->assertDontSee('Назад до листів')
            ->call('openMessage', 7)
            ->assertSet('selectedMessage.uid', 7)
            ->assertSee('Назад до листів')
            ->assertSee('Текст листа для мобільного перегляду.')
            ->call('closeMessage')
            ->assertSet('selectedMessage', null)
            ->assertDontSee('Назад до листів');
    }

    public function test_web_mail_translates_a_foreign_message_inline_and_restores_the_original(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);

        $this->mock(AdminProMailboxService::class, function (MockInterface $mock): void {
            $folders = [
                ['key' => 'inbox', 'label' => 'Вхідні', 'total' => 1, 'unread' => 1],
                ['key' => 'archive', 'label' => 'Архів', 'total' => 0, 'unread' => 0],
                ['key' => 'spam', 'label' => 'Спам', 'total' => 0, 'unread' => 0],
                ['key' => 'trash', 'label' => 'Видалені', 'total' => 0, 'unread' => 0],
            ];
            $messages = [
                'data' => [[
                    'uid' => 8,
                    'subject' => 'Verification required',
                    'from_name' => 'Apple Developer',
                    'from_address' => 'developer@email.apple.com',
                    'date' => now()->toAtomString(),
                    'read' => false,
                    'flagged' => false,
                    'folder' => 'inbox',
                ]],
                'meta' => ['current_page' => 1, 'per_page' => 30, 'total' => 1, 'last_page' => 1],
            ];

            $mock->shouldReceive('configured')->twice()->andReturn(true);
            $mock->shouldReceive('folders')->twice()->andReturn($folders);
            $mock->shouldReceive('messages')->twice()->with(1, 30, '', 'inbox', 'all')->andReturn($messages);
            $mock->shouldReceive('message')->once()->with(8, 'inbox')->andReturn([
                ...$messages['data'][0],
                'read' => true,
                'body' => 'Hello, we received your documents and will reply as soon as possible.',
                'links' => [],
            ]);
        });
        $this->mock(MailTranslationService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('configured')->once()->andReturn(true);
            $mock->shouldReceive('translateToUkrainian')
                ->once()
                ->with(
                    'Verification required',
                    'Hello, we received your documents and will reply as soon as possible.',
                )
                ->andReturn([
                    'subject' => 'Потрібна перевірка',
                    'body' => 'Вітаємо, ми отримали ваші документи та відповімо якомога швидше.',
                    'source_language' => 'EN',
                ]);
        });

        $this->actingAs($adminPro);

        Livewire::test(AdminProMailPage::class)
            ->call('openMessage', 8)
            ->assertSet('translationSuggested', true)
            ->assertSee('Перекласти українською')
            ->call('translateSelectedMessage')
            ->assertSet('translatedMessage.subject', 'Потрібна перевірка')
            ->assertSee('Вітаємо, ми отримали ваші документи')
            ->assertSee('Показати оригінал')
            ->call('showOriginalMessage')
            ->assertSet('translatedMessage', null)
            ->assertSee('Hello, we received your documents');
    }

    public function test_only_authorized_mail_users_can_download_attachments(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        $ordinaryAdmin = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);

        $this->mock(AdminProMailboxService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('attachment')
                ->once()
                ->with(15, '2.1', 'inbox')
                ->andReturn([
                    'part' => '2.1',
                    'name' => 'звіт.pdf',
                    'mime_type' => 'application/pdf',
                    'size' => 11,
                    'inline' => false,
                    'content_id' => '',
                    'content' => '%PDF-test%',
                ]);
        });

        $url = route('admin-pro.mail.attachment', [
            'uid' => 15,
            'part' => '2.1',
            'folder' => 'inbox',
            'inline' => 1,
        ]);

        $this->actingAs($ordinaryAdmin)->get($url)->assertForbidden();

        $this->actingAs($adminPro)
            ->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Disposition', 'inline; filename=zvit.pdf; filename*=utf-8\'\'%D0%B7%D0%B2%D1%96%D1%82.pdf')
            ->assertSee('%PDF-test%', false);
    }

    public function test_svg_mail_attachments_are_download_only(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);

        $this->mock(AdminProMailboxService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('attachment')->with(20, '2', 'inbox')->once()->andReturn([
                'name' => 'illustration.svg',
                'mime_type' => 'image/svg+xml',
                'content' => '<svg xmlns="http://www.w3.org/2000/svg"/>',
            ]);
        });

        $this->actingAs($adminPro)->get(route('admin-pro.mail.attachment', [
            'uid' => 20, 'part' => '2', 'inline' => 1,
        ]))->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=illustration.svg')
            ->assertHeader('Content-Security-Policy', "sandbox; default-src 'none'; frame-ancestors 'none'");
    }

    public function test_admin_pro_can_register_a_private_web_push_device(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        $ordinaryAdmin = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);
        $token = str_repeat('w', 64);

        $this->actingAs($ordinaryAdmin)
            ->putJson('/admin/admin-pro/mail/push-device', ['token' => $token])
            ->assertForbidden();

        $this->actingAs($adminPro)
            ->putJson('/admin/admin-pro/mail/push-device', ['token' => $token])
            ->assertOk();

        $this->assertDatabaseHas('mobile_push_devices', [
            'user_id' => $adminPro->id,
            'token_hash' => hash('sha256', $token),
            'platform' => 'web',
        ]);
        $device = MobilePushDevice::query()->firstOrFail();
        $this->assertSame($token, $device->token);
        $this->assertTrue($device->preferences['push_mail']);
    }

    public function test_mail_checker_notifies_users_with_mail_access_without_exposing_message_body(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);
        AdminProMailCheckpoint::query()->create([
            'mailbox' => 'post@omc.pl.ua',
            'uid_validity' => 10,
            'last_uid' => 40,
        ]);
        config()->set('admin_pro_mail.address', 'post@omc.pl.ua');

        $this->mock(AdminProMailboxService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('configured')->once()->andReturn(true);
            $mock->shouldReceive('newMessageBatch')->once()->with(40, 10)->andReturn([
                'uid_validity' => 10,
                'last_uid' => 41,
                'reset' => false,
                'messages' => [[
                    'uid' => 41,
                    'subject' => 'Новий документ',
                    'from_name' => 'Apple',
                    'from_address' => 'sender@example.com',
                    'date' => now()->toAtomString(),
                    'read' => false,
                    'flagged' => false,
                    'folder' => 'inbox',
                ]],
            ]);
        });
        $this->mock(FcmPushService::class, function (MockInterface $mock) use ($adminPro): void {
            $mock->shouldReceive('configured')->once()->andReturn(true);
            $mock->shouldReceive('sendToUser')
                ->once()
                ->withArgs(fn (User $user, string $title, string $body, array $data, string $preference): bool => $user->is($adminPro)
                    && $title === 'Новий лист від Apple'
                    && $body === 'Новий документ'
                    && $data['type'] === 'admin_pro_mail'
                    && $preference === 'push_mail')
                ->andReturn(['sent' => 1, 'failed' => 0, 'skipped' => false]);
        });

        $this->artisan('admin-pro-mail:check')->assertSuccessful();
        $this->assertDatabaseHas('admin_pro_mail_checkpoints', ['last_uid' => 41]);
    }

    public function test_mail_checker_keeps_checkpoint_when_firebase_is_not_configured(): void
    {
        $adminPro = User::factory()->create(['role' => 'admin']);
        AdminProAssignment::transferTo($adminPro);
        AdminProMailCheckpoint::query()->create([
            'mailbox' => 'post@omc.pl.ua',
            'uid_validity' => 10,
            'last_uid' => 40,
        ]);
        config()->set('admin_pro_mail.address', 'post@omc.pl.ua');

        $this->mock(AdminProMailboxService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('configured')->once()->andReturn(true);
            $mock->shouldReceive('newMessageBatch')->once()->with(40, 10)->andReturn([
                'uid_validity' => 10,
                'last_uid' => 41,
                'reset' => false,
                'messages' => [[
                    'uid' => 41,
                    'subject' => 'Новий документ',
                    'from_name' => 'Apple',
                    'from_address' => 'sender@example.com',
                    'date' => now()->toAtomString(),
                    'read' => false,
                    'flagged' => false,
                    'folder' => 'inbox',
                ]],
            ]);
        });
        $this->mock(FcmPushService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('configured')->once()->andReturn(false);
            $mock->shouldNotReceive('sendToUser');
        });

        $this->artisan('admin-pro-mail:check')->assertFailed();
        $this->assertDatabaseHas('admin_pro_mail_checkpoints', ['last_uid' => 40]);
    }
}
