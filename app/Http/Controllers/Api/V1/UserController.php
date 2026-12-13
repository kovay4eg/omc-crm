<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\AdminProAssignment;
use App\Models\User;
use App\Services\AdminProMailAccessService;
use App\Services\CrmUserSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private readonly CrmUserSecurityService $userSecurity) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeAdmin($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $adminProId = AdminProAssignment::currentUserId();

        return UserResource::collection(User::query()
            ->when($adminProId, fn ($query) => $query->where('id', '!=', $adminProId))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query
                ->where(fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
            ->latest()
            ->paginate($filters['per_page'] ?? 50));
    }

    public function store(Request $request): UserResource
    {
        $this->authorizeAdmin($request);
        $user = $this->userSecurity->create($request->user(), $request->validate($this->rules()));
        system_log('create_user', 'Створено користувача CRM: '.$user->email);

        return new UserResource($user);
    }

    public function update(Request $request, User $user): UserResource
    {
        $this->authorizeAdmin($request);
        $data = $request->validate($this->rules($user));
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $user = $this->userSecurity->update($request->user(), $user, $data);
        system_log('update_user', 'Оновлено користувача CRM: '.$user->email);

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdmin($request);

        $email = $user->email;
        $this->userSecurity->delete($request->user(), $user);
        system_log('delete_user', 'Видалено користувача CRM: '.$email);

        return response()->json(['message' => 'Користувача видалено.']);
    }

    public function updateMailAccess(Request $request, User $user, AdminProMailAccessService $mailAccess): UserResource
    {
        $actor = $request->user();
        abort_unless($actor->isAdminPro(), 403, 'Керувати доступом до пошти може лише AdminPro.');
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'current_password' => ['required', 'string', 'max:255'],
        ]);
        abort_unless(Hash::check($data['current_password'], $actor->password), 422, 'Невірний поточний пароль.');

        DB::transaction(function () use ($actor, $user, $data, $mailAccess): void {
            $locked = User::query()->whereKey([$actor->getKey(), $user->getKey()])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = $locked->get($actor->getKey());
            $target = $locked->get($user->getKey());
            abort_unless($current?->isAdminPro() && hash_equals($current->password, $actor->password), 403);
            abort_unless($target && ! $target->isAdminPro()
                && in_array($target->role, ['admin', 'editor', 'content'], true), 422,
                'Оберіть іншого користувача CRM.');
            $mailAccess->setAccess($current, $target, (bool) $data['enabled']);
        });

        return new UserResource($user->refresh());
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'editor', 'content'])],
            'gender' => ['sometimes', 'nullable', Rule::in(array_keys(User::GENDER_OPTIONS))],
        ];
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403, 'Керування користувачами доступне лише адміністраторам.');
    }
}
