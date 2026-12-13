<?php

namespace Tests\Feature\Api\V1;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PositionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_positions_without_cascading_to_employees(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']), ['crm:access']);
        $id = $this->postJson('/api/v1/team/positions', ['name' => 'Координатор'])
            ->assertCreated()->json('data.id');
        $this->getJson('/api/v1/team/positions')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->patchJson('/api/v1/team/positions/'.$id, ['name' => 'Старший координатор'])
            ->assertOk()->assertJsonPath('data.name', 'Старший координатор');
        $employee = Employee::query()->create([
            'first_name' => 'Тест', 'last_name' => 'Працівник', 'position_id' => $id,
        ]);
        $this->deleteJson('/api/v1/team/positions/'.$id)->assertConflict();
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'position_id' => $id]);
        $anotherId = $this->postJson('/api/v1/team/positions', ['name' => 'Асистент'])
            ->assertCreated()->json('data.id');
        $this->deleteJson('/api/v1/team/positions/'.$anotherId)->assertOk();
        $this->assertDatabaseMissing('positions', ['id' => $anotherId]);
    }

    public function test_other_roles_cannot_manage_positions(): void
    {
        foreach (['editor', 'content'] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role]), ['crm:access']);
            $this->getJson('/api/v1/team/positions')->assertForbidden();
            $this->postJson('/api/v1/team/positions', ['name' => 'Посада'])->assertForbidden();
        }
    }
}
