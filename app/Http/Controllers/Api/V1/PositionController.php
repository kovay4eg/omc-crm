<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PositionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        return response()->json(['data' => Position::query()->orderBy('name')->get(['id', 'name'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);
        $position = Position::query()->create($this->nameData($request));
        system_log('create_position', 'Додано посаду з мобільного застосунку: '.$position->name);

        return response()->json(['data' => $position->only(['id', 'name'])], 201);
    }

    public function update(Request $request, Position $position): JsonResponse
    {
        $this->authorizeAdmin($request);
        $position->update($this->nameData($request, $position));
        system_log('update_position', 'Оновлено посаду з мобільного застосунку: '.$position->name);

        return response()->json(['data' => $position->only(['id', 'name'])]);
    }

    public function destroy(Request $request, Position $position): JsonResponse
    {
        $this->authorizeAdmin($request);
        DB::transaction(function () use ($position): void {
            $locked = Position::query()->lockForUpdate()->findOrFail($position->id);
            abort_if(Employee::query()->where('position_id', $locked->id)->exists(), 409,
                'Спочатку призначте працівникам іншу посаду.');

            $locked->delete();
            system_log('delete_position', 'Видалено посаду з мобільного застосунку: '.$locked->name);
        });

        return response()->json(['message' => 'Посаду видалено.']);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403, 'Керування посадами доступне лише адміністраторам.');
    }

    private function nameData(Request $request, ?Position $position = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('positions', 'name')->ignore($position)],
        ]);
    }
}
