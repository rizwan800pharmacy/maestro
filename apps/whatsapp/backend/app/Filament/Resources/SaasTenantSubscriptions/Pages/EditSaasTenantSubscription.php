<?php

namespace App\Filament\Resources\SaasTenantSubscriptions\Pages;

use App\Filament\Resources\SaasTenantSubscriptions\SaasTenantSubscriptionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSaasTenantSubscription extends EditRecord
{
    protected static string $resource = SaasTenantSubscriptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
