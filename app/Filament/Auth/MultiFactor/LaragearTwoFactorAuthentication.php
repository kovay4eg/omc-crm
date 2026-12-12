<?php

namespace App\Filament\Auth\MultiFactor;

use App\Models\User;
use Closure;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Forms\Components\TextInput;
use Illuminate\Contracts\Auth\Authenticatable;
use SensitiveParameter;

class LaragearTwoFactorAuthentication implements MultiFactorAuthenticationProvider
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'laragear';
    }

    public function getLoginFormLabel(): string
    {
        return 'Застосунок-автентифікатор';
    }

    public function isEnabled(Authenticatable $user): bool
    {
        return $user instanceof User && $user->hasTwoFactorEnabled();
    }

    public function getManagementSchemaComponents(): array
    {
        // Enrollment continues to be managed by the existing CRM/mobile flow.
        // This provider only reuses an already-enabled Laragear factor at login.
        return [];
    }

    public function getChallengeFormComponents(Authenticatable $user): array
    {
        return [
            TextInput::make('code')
                ->label('Код 2FA або резервний код')
                ->helperText('Введіть код із застосунку-автентифікатора або один із резервних кодів.')
                ->autocomplete('one-time-code')
                ->required()
                ->maxLength(64)
                ->rule(fn (): Closure => function (string $attribute, #[SensitiveParameter] mixed $value, Closure $fail) use ($user): void {
                    if ($user instanceof User && is_string($value) && $user->validateTwoFactorCode(trim($value))) {
                        return;
                    }

                    $fail('Невірний або вже використаний код 2FA.');
                }),
        ];
    }
}
