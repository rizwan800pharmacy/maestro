<?php

namespace App\Filament\Resources\CrmTags\Pages;

use App\Filament\Resources\CrmTags\CrmTagResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCrmTags extends ListRecords
{
    protected static string $resource = CrmTagResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
