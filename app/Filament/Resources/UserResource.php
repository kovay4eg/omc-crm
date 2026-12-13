<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\AdminProAssignment;
use App\Models\User;
use App\Services\AdminProMailAccessService;
use App\Services\CrmUserSecurityService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-m-users';

    /**
     * ТІЛЬКИ АДМІН
     */
    public static function canViewAny(): bool
    {
        return auth()->user()?->getActiveRole() === 'admin';
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->getActiveRole() === 'admin';
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->getActiveRole() === 'admin'
            && $record instanceof User
            && ! $record->isAdminPro();
    }

    public static function canDelete($record): bool
    {
        $actor = auth()->user();

        return $actor instanceof User
            && $record instanceof User
            && app(CrmUserSecurityService::class)->canDelete($actor, $record);
    }

    public static function getEloquentQuery(): Builder
    {
        $adminProId = AdminProAssignment::currentUserId();

        return parent::getEloquentQuery()
            ->when($adminProId, fn (Builder $query): Builder => $query->whereKeyNot($adminProId));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),

            Select::make('gender')
                ->label('Гендер')
                ->options(User::GENDER_OPTIONS)
                ->default('unspecified')
                ->visible(fn (): bool => auth()->user()?->isAdminPro() === true)
                ->required(fn (string $operation): bool => $operation === 'create' && auth()->user()?->isAdminPro() === true),

            TextInput::make('email')->email()->required(),

            TextInput::make('password')
                ->password()
                ->required(fn ($context) => $context === 'create')
                ->dehydrateStateUsing(fn ($state) => filled($state) ? bcrypt($state) : null)
                ->dehydrated(fn ($state) => filled($state)),

            Select::make('role')
                ->label('Роль')
                ->options([
                    'admin' => '👑 Адмін',
                    'editor' => '🛠 Редактор',
                    'content' => '🎨 Контент-мейкер',
                ])
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Імʼя')->searchable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable(),
                Tables\Columns\BadgeColumn::make('role')
                    ->label('Роль')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'admin' => '👑 Адмін',
                        'editor' => '🛠 Редактор',
                        'content' => '🎨 Контент-мейкер',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('created_at')->label('Створено')->dateTime(),
                Tables\Columns\IconColumn::make('mail_access')
                    ->label('Пошта')
                    ->state(fn (User $record): bool => $record->canAccessAdminProMail())
                    ->boolean(),
            ])
            ->actions([
                EditAction::make(),
                Action::make('delete_user')
                    ->label('Видалити')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => static::canDelete($record))
                    ->action(fn (User $record) => app(CrmUserSecurityService::class)->delete(auth()->user(), $record)),
                Action::make('toggle_mail_access')
                    ->label(fn (User $record): string => $record->canAccessAdminProMail() ? 'Забрати пошту' : 'Надати пошту')
                    ->icon(fn (User $record): string => $record->canAccessAdminProMail() ? 'heroicon-o-lock-closed' : 'heroicon-o-envelope')
                    ->color(fn (User $record): string => $record->canAccessAdminProMail() ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record): string => $record->canAccessAdminProMail()
                        ? 'Відкликати доступ до пошти?'
                        : 'Надати повний доступ до пошти?')
                    ->modalDescription('Користувач матиме доступ до всіх листів, папок, надсилання та видалення повідомлень.')
                    ->visible(fn (User $record): bool => auth()->user()?->isAdminPro() === true && ! $record->isAdminPro())
                    ->action(function (User $record): void {
                        app(AdminProMailAccessService::class)->setAccess(
                            auth()->user(),
                            $record,
                            ! $record->canAccessAdminProMail(),
                        );
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
