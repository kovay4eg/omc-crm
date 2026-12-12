<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdminProAssignment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminProController extends Controller
{
    public function transfer(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdminPro(), 403, 'Передавати права може лише поточний AdminPro.');
        $data = $request->validate([
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
            'current_password' => ['required', 'string', 'max:255'],
        ]);
        abort_unless(Hash::check($data['current_password'], $request->user()->password), 422,
            'Поточний пароль введено неправильно.');

        $actor = $request->user();
        $targetId = (int) $data['target_user_id'];
        abort_if($targetId === $actor->getKey(), 422, 'Оберіть інший обліковий запис.');

        $target = DB::transaction(function () use ($actor, $targetId): User {
            $users = User::query()->whereKey([$actor->getKey(), $targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = $users->get($actor->getKey());
            $target = $users->get($targetId);

            abort_unless($current?->isAdminPro() && hash_equals($current->password, $actor->password), 403,
                'Стан облікового запису змінився. Увійдіть знову.');
            abort_unless($target?->role === 'admin', 422, 'Передати AdminPro можна лише адміністратору.');

            AdminProAssignment::transferTo($target);
            $current->tokens()->delete();
            $target->tokens()->delete();
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                    ->whereIn('user_id', [$current->getKey(), $target->getKey()])->delete();
            }

            return $target;
        }, 3);
        system_log('transfer_admin_pro', 'Права AdminPro передано користувачу '.$target->email);

        return response()->json([
            'message' => 'Права AdminPro передано. Поточний сеанс потрібно завершити.',
        ]);
    }
}
