<?php

namespace App\Filament\Resources\SaasPlanFeatures\Pages;

use App\Filament\Resources\SaasPlanFeatures\SaasPlanFeatureResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSaasPlanFeature extends EditRecord
{
    protected static string $resource = SaasPlanFeatureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
