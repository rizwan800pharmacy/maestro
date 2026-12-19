<?php

namespace App\Filament\Resources\SaasTenantFeatureOverrides\Pages;

use App\Filament\Resources\SaasTenantFeatureOverrides\SaasTenantFeatureOverrideResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSaasTenantFeatureOverride extends EditRecord
{
    protected static string $resource = SaasTenantFeatureOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
