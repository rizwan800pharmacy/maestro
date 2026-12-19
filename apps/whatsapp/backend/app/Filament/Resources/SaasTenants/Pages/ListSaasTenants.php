<?php

namespace App\Filament\Resources\SaasTenants\Pages;

use App\Filament\Resources\SaasTenants\SaasTenantResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSaasTenants extends ListRecords
{
    protected static string $resource = SaasTenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
