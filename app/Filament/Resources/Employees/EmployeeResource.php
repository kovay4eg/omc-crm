<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use App\Filament\Resources\Employees\Tables\EmployeesTable;
use App\Models\Employee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static ?string $navigationLabel = 'Працівники хабу';

    protected static ?string $modelLabel = 'Працівник';

    protected static ?string $pluralModelLabel = 'Працівники';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'last_name';

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return static::authorizationResponse(static::activeUserCanView());
    }

    public static function getViewAuthorizationResponse(Model $record): Response
    {
        return static::authorizationResponse(static::activeUserCanView());
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function getEditAuthorizationResponse(Model $record): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function getReorderAuthorizationResponse(): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function getForceDeleteAuthorizationResponse(Model $record): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function getForceDeleteAnyAuthorizationResponse(): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function getReplicateAuthorizationResponse(Model $record): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function getRestoreAuthorizationResponse(Model $record): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function getRestoreAnyAuthorizationResponse(): Response
    {
        return static::authorizationResponse(static::activeUserCanManage());
    }

    public static function form(Schema $schema): Schema
    {
        return EmployeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployees::route('/'),
            'create' => CreateEmployee::route('/create'),
            'edit' => EditEmployee::route('/{record}/edit'),
        ];
    }

    private static function activeUserCanView(): bool
    {
        return in_array(auth()->user()?->getActiveRole(), ['admin', 'editor', 'content'], true);
    }

    private static function activeUserCanManage(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    private static function authorizationResponse(bool $allowed): Response
    {
        return $allowed ? Response::allow() : Response::deny();
    }
}
