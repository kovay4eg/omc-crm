<?php

namespace Tests\Feature;

use App\Filament\Auth\MultiFactor\LaragearTwoFactorAuthentication;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentTwoFactorLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_panel_reuses_the_existing_laragear_factor_without_requiring_enrollment(): void
    {
        $provider = collect(Filament::getMultiFactorAuthenticationProviders())
            ->first(fn ($provider): bool => $provider instanceof LaragearTwoFactorAuthentication);
        $user = User::factory()->create(['role' => 'admin']);

        $this->assertInstanceOf(LaragearTwoFactorAuthentication::class, $provider);
        $this->assertFalse($provider->isEnabled($user));

        $user->createTwoFactorAuth();
        $user->enableTwoFactorAuth();

        $this->assertTrue($provider->isEnabled($user->fresh()));
    }

    public function test_user_without_two_factor_can_still_sign_in_without_enrollment_lockout(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertRedirect(Filament::getUrl());

        $this->assertAuthenticatedAs($user);
    }

    public function test_enabled_two_factor_stops_password_only_login_and_accepts_the_existing_totp(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $user->createTwoFactorAuth();
        $user->enableTwoFactorAuth();
        $code = $user->makeTwoFactorCode();

        $login = Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertSet(
                'userUndertakingMultiFactorAuthentication',
                fn (?string $challenge): bool => filled($challenge),
            );

        $this->assertGuest();

        $login
            ->set('data.multiFactor.laragear.code', $code)
            ->call('authenticate')
            ->assertRedirect(Filament::getUrl());

        $this->assertAuthenticatedAs($user);
    }

    public function test_enabled_two_factor_rejects_an_invalid_code(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $user->createTwoFactorAuth();
        $user->enableTwoFactorAuth();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->set('data.multiFactor.laragear.code', 'invalid-code')
            ->call('authenticate')
            ->assertHasErrors(['data.multiFactor.laragear.code']);

        $this->assertGuest();
    }

    public function test_existing_recovery_code_can_complete_the_web_challenge_and_is_marked_used(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $user->createTwoFactorAuth();
        $user->enableTwoFactorAuth();
        $recoveryCode = $user->getRecoveryCodes()->first()['code'];

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $user->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->set('data.multiFactor.laragear.code', $recoveryCode)
            ->call('authenticate')
            ->assertRedirect(Filament::getUrl());

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(
            $user->fresh()->getRecoveryCodes()->firstWhere('code', $recoveryCode)['used_at'],
        );
    }
}
