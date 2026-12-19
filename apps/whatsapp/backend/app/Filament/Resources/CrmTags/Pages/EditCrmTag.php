<?php

namespace App\Filament\Resources\CrmTags\Pages;

use App\Filament\Resources\CrmTags\CrmTagResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCrmTag extends EditRecord
{
    protected static string $resource = CrmTagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
