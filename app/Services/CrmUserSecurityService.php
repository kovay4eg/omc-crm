<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CrmUserSecurityService
{
    public function create(User $actor, array $attributes): User
    {
        abort_unless($actor->isAdmin(), 403, 'Керування користувачами доступне лише адміністраторам.');
        $this->assertCanSetGender($actor, $attributes);

        return User::query()->create($attributes);
    }

    public function update(User $actor, User $target, array $attributes): User
    {
        return DB::transaction(function () use ($actor, $target, $attributes): User {
            $target = User::query()->lockForUpdate()->findOrFail($target->getKey());
            $this->assertCanUpdate($actor, $target, $attributes);

            $oldRole = $target->role;
            $oldPassword = (string) $target->getRawOriginal('password');

            $target->update($attributes);

            if ($oldRole !== $target->role || $oldPassword !== (string) $target->getRawOriginal('password')) {
                $target->tokens()->delete();
                DB::table('sessions')->where('user_id', $target->getKey())->delete();
                $target->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
            }

            return $target->refresh();
        });
    }

    public function delete(User $actor, User $target): void
    {
        DB::transaction(function () use ($actor, $target): void {
            $target = User::query()->lockForUpdate()->findOrFail($target->getKey());
            $this->assertCanDelete($actor, $target);
            $target->tokens()->delete();
            DB::table('sessions')->where('user_id', $target->getKey())->delete();
            $target->delete();
        });
    }

    public function canDelete(User $actor, User $target): bool
    {
        if (! $actor->isAdmin() || $target->isAdminPro() || $actor->is($target)) {
            return false;
        }

        return $target->role !== 'admin' || User::query()->where('role', 'admin')->count() > 1;
    }

    private function assertCanUpdate(User $actor, User $target, array $attributes): void
    {
        abort_unless($actor->isAdmin(), 403, 'Керування користувачами доступне лише адміністраторам.');
        abort_if($target->isAdminPro(), 403, 'Обліковий запис AdminPro змінюється лише через його профіль.');
        $this->assertCanSetGender($actor, $attributes);

        $newRole = (string) ($attributes['role'] ?? $target->role);
        abort_if($actor->is($target) && $newRole !== $target->role, 422, 'Не можна змінювати власну роль через керування користувачами.');

        if ($target->role === 'admin' && $newRole !== 'admin') {
            $adminIds = User::query()->where('role', 'admin')->lockForUpdate()->pluck('id');
            abort_if($adminIds->count() <= 1, 422, 'Не можна змінити роль останнього адміністратора.');
        }
    }

    private function assertCanSetGender(User $actor, array $attributes): void
    {
        abort_if(array_key_exists('gender', $attributes) && ! $actor->isAdminPro(), 403, 'Вказувати гендер може лише AdminPro.');
    }

    private function assertCanDelete(User $actor, User $target): void
    {
        abort_unless($actor->isAdmin(), 403, 'Керування користувачами доступне лише адміністраторам.');
        abort_if($target->isAdminPro(), 403, 'Обліковий запис AdminPro не можна видалити.');
        abort_if($actor->is($target), 422, 'Не можна видалити власний обліковий запис.');

        if ($target->role === 'admin') {
            $adminIds = User::query()->where('role', 'admin')->lockForUpdate()->pluck('id');
            abort_if($adminIds->count() <= 1, 422, 'Не можна видалити останнього адміністратора.');
        }
    }
}
