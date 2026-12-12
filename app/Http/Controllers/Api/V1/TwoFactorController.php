<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['data' => [
            'enabled' => $user->hasTwoFactorEnabled(),
            'recovery_codes_left' => $user->hasTwoFactorEnabled()
                ? $user->getRecoveryCodes()->whereNull('used_at')->count()
                : 0,
        ]]);
    }

    public function prepare(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'max:255'],
        ], [
            'password.required' => 'Оновіть ОМЦ CRM до актуальної версії та підтвердьте поточний пароль.',
        ]);
        $user = $request->user();
        abort_if($user->hasTwoFactorEnabled(), 422, 'Двофакторна автентифікація вже увімкнена.');
        abort_unless(Hash::check($data['password'], $user->password), 422, 'Невірний пароль.');

        $sessionFingerprint = $this->currentSessionFingerprint($request);

        $secret = $user->createTwoFactorAuth();
        $secretFingerprint = hash('sha256', $secret->toString());
        $expiresAt = now()->addMinutes(10);
        Cache::put(
            $this->enrollmentKey($user, $sessionFingerprint),
            $secretFingerprint,
            $expiresAt,
        );
        Cache::put(
            $this->activeEnrollmentKey($user),
            [
                'session' => $sessionFingerprint,
                'secret' => $secretFingerprint,
            ],
            $expiresAt,
        );
        system_log('prepare_two_factor', 'Розпочато налаштування двофакторної автентифікації.');

        return response()->json(['data' => [
            'secret' => $secret->toString(),
            'uri' => $secret->toUri(),
        ]]);
    }

    public function confirm(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = $request->user();
        abort_if($user->hasTwoFactorEnabled(), 422, 'Двофакторна автентифікація вже увімкнена.');
        abort_unless($user->twoFactorAuth()->exists(), 422, 'Спочатку підтвердьте пароль і почніть налаштування 2FA.');

        $sessionFingerprint = $this->currentSessionFingerprint($request);
        $enrollmentKey = $this->enrollmentKey($user, $sessionFingerprint);
        $expectedSecret = Cache::get($enrollmentKey);
        $activeEnrollment = Cache::get($this->activeEnrollmentKey($user));
        $currentSecretFingerprint = hash('sha256', $user->twoFactorAuth->toString());

        abort_unless(
            is_string($expectedSecret)
                && hash_equals($expectedSecret, $currentSecretFingerprint)
                && is_array($activeEnrollment)
                && hash_equals((string) ($activeEnrollment['session'] ?? ''), $sessionFingerprint)
                && hash_equals((string) ($activeEnrollment['secret'] ?? ''), $currentSecretFingerprint),
            422,
            'Підтвердьте пароль і почніть налаштування 2FA заново на цьому пристрої.',
        );

        if (! $user->confirmTwoFactorAuth($data['code'])) {
            throw ValidationException::withMessages(['code' => ['Невірний код. Перевірте час на пристрої та спробуйте ще раз.']]);
        }

        Cache::forget($enrollmentKey);
        Cache::forget($this->activeEnrollmentKey($user));
        system_log('enable_two_factor', 'Увімкнено двофакторну автентифікацію.');

        return response()->json([
            'message' => 'Двофакторну автентифікацію увімкнено.',
            'data' => ['recovery_codes' => $this->codes($user)],
        ]);
    }

    public function regenerate(Request $request): JsonResponse
    {
        $data = $this->validateProtectedAction($request);
        $user = $request->user();
        abort_unless($user->hasTwoFactorEnabled(), 422, 'Двофакторна автентифікація не увімкнена.');
        abort_unless(Hash::check($data['password'], $user->password), 422, 'Невірний пароль.');
        abort_unless($user->validateTwoFactorCode($data['code'], false), 422, 'Невірний код 2FA.');

        $user->generateRecoveryCodes();
        system_log('regenerate_two_factor_codes', 'Оновлено резервні коди 2FA.');

        return response()->json(['data' => ['recovery_codes' => $this->codes($user)]]);
    }

    public function disable(Request $request): JsonResponse
    {
        $data = $this->validateProtectedAction($request);
        $user = $request->user();
        abort_unless(Hash::check($data['password'], $user->password), 422, 'Невірний пароль.');
        abort_unless($user->validateTwoFactorCode($data['code']), 422, 'Невірний код 2FA.');

        $user->disableTwoFactorAuth();
        system_log('disable_two_factor', 'Вимкнено двофакторну автентифікацію.');

        return response()->json(['message' => 'Двофакторну автентифікацію вимкнено.']);
    }

    private function validateProtectedAction(Request $request): array
    {
        return $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'min:6', 'max:32'],
        ]);
    }

    private function codes(User $user): array
    {
        return $user->getRecoveryCodes()->pluck('code')->values()->all();
    }

    private function enrollmentKey(User $user, string $sessionFingerprint): string
    {
        return 'crm:two-factor-enrollment:'.$user->getKey().':'.$sessionFingerprint;
    }

    private function activeEnrollmentKey(User $user): string
    {
        return 'crm:two-factor-enrollment:'.$user->getKey().':active';
    }

    private function currentSessionFingerprint(Request $request): string
    {
        $bearerToken = $request->bearerToken();

        abort_unless(filled($bearerToken), 403, 'Налаштування 2FA доступне лише з авторизованого мобільного сеансу.');

        return hash('sha256', $bearerToken);
    }
}
