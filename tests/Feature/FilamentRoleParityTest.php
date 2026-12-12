<?php

namespace Tests\Feature;

use App\Filament\Pages\HomepageSettings;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FilamentRoleParityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_admin_can_manage_staff_and_homepage(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $employee = $this->makeEmployee();

        $this->assertTrue(EmployeeResource::canViewAny());
        $this->assertTrue(EmployeeResource::canCreate());
        $this->assertTrue(EmployeeResource::canEdit($employee));
        $this->assertTrue(EmployeeResource::canDelete($employee));
        $this->assertTrue(EmployeeResource::canDeleteAny());
        $this->assertTrue(EmployeeResource::canReorder());
        $this->assertTrue(HomepageSettings::canAccess());

        Livewire::test(ListEmployees::class)
            ->assertActionVisible('create')
            ->assertTableActionVisible('edit', $employee)
            ->assertTableBulkActionVisible('delete')
            ->assertTableActionVisible('edit_team_banner')
            ->assertTableActionVisible('manage_departments')
            ->assertTableActionVisible('manage_positions');
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admin_roles_can_view_staff_but_cannot_mutate_admin_owned_staff_data(string $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $employee = $this->makeEmployee();

        $this->assertTrue(EmployeeResource::canViewAny());
        $this->assertFalse(EmployeeResource::canCreate());
        $this->assertFalse(EmployeeResource::canEdit($employee));
        $this->assertFalse(EmployeeResource::canDelete($employee));
        $this->assertFalse(EmployeeResource::canDeleteAny());
        $this->assertFalse(EmployeeResource::canReorder());
        $this->assertFalse(HomepageSettings::canAccess());

        $list = Livewire::test(ListEmployees::class)
            ->assertActionHidden('create')
            ->assertTableActionHidden('edit', $employee)
            ->assertTableBulkActionHidden('delete')
            ->assertTableActionHidden('edit_team_banner')
            ->assertTableActionHidden('manage_positions');

        if ($role === 'editor') {
            $list->assertTableActionVisible('manage_departments');
        } else {
            $list->assertTableActionHidden('manage_departments');
        }
    }

    public function test_admin_previewing_editor_cannot_use_admin_owned_staff_or_homepage_mutations(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        session(['preview_role' => 'editor']);

        $this->assertFalse(EmployeeResource::canCreate());
        $this->assertFalse(EmployeeResource::canReorder());
        $this->assertFalse(HomepageSettings::canAccess());

        Livewire::test(ListEmployees::class)
            ->assertActionHidden('create')
            ->assertTableBulkActionHidden('delete')
            ->assertTableActionHidden('edit_team_banner')
            ->assertTableActionVisible('manage_departments')
            ->assertTableActionHidden('manage_positions');
    }

    public static function nonAdminRoles(): array
    {
        return [
            'editor' => ['editor'],
            'content maker' => ['content'],
        ];
    }

    private function makeEmployee(): Employee
    {
        $position = Position::query()->create(['name' => 'Координатор']);

        return Employee::query()->create([
            'first_name' => 'Тест',
            'last_name' => 'Працівник',
            'position_id' => $position->id,
        ]);
    }
}
