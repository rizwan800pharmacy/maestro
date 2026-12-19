<?php

namespace App\Filament\Resources\SaasTenantSubscriptions\Pages;

use App\Filament\Resources\SaasTenantSubscriptions\SaasTenantSubscriptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSaasTenantSubscriptions extends ListRecords
{
    protected static string $resource = SaasTenantSubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
