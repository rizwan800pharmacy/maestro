<?php

namespace App\Filament\Resources\SaasTenants\Pages;

use App\Filament\Resources\SaasTenants\SaasTenantResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSaasTenant extends EditRecord
{
    protected static string $resource = SaasTenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
