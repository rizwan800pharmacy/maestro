<?php

namespace App\Filament\Resources\SaasTenantFeatureOverrides\Pages;

use App\Filament\Resources\SaasTenantFeatureOverrides\SaasTenantFeatureOverrideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSaasTenantFeatureOverrides extends ListRecords
{
    protected static string $resource = SaasTenantFeatureOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
