<?php

namespace App\Filament\Resources\SaasPlanFeatures\Pages;

use App\Filament\Resources\SaasPlanFeatures\SaasPlanFeatureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSaasPlanFeatures extends ListRecords
{
    protected static string $resource = SaasPlanFeatureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
