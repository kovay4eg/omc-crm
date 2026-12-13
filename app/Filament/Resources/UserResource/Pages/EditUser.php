<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Services\CrmUserSecurityService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // This attribute is hidden from general model serialization.
        if (auth()->user()?->isAdminPro() === true) {
            $data['gender'] = $this->getRecord()->gender;
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(CrmUserSecurityService::class)->update(auth()->user(), $record, $data);
    }
}
