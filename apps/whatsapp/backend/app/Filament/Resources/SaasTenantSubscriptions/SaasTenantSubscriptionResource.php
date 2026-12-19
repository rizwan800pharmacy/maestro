<?php

namespace App\Filament\Resources\SaasTenantSubscriptions;

use App\Filament\Resources\SaasTenantSubscriptions\Pages\CreateSaasTenantSubscription;
use App\Filament\Resources\SaasTenantSubscriptions\Pages\EditSaasTenantSubscription;
use App\Filament\Resources\SaasTenantSubscriptions\Pages\ListSaasTenantSubscriptions;
use App\Filament\Resources\SaasTenantSubscriptions\Schemas\SaasTenantSubscriptionForm;
use App\Filament\Resources\SaasTenantSubscriptions\Tables\SaasTenantSubscriptionsTable;
use App\Models\SaasTenantSubscription;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SaasTenantSubscriptionResource extends Resource
{
    protected static ?string $model = SaasTenantSubscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|\UnitEnum|null $navigationGroup = 'SaaS Admin';

    protected static ?string $navigationLabel = 'Subscriptions';

    protected static ?int $navigationSort = 40;

    public static function form(Schema $schema): Schema
    {
        return SaasTenantSubscriptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SaasTenantSubscriptionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSaasTenantSubscriptions::route('/'),
            'create' => CreateSaasTenantSubscription::route('/create'),
            'edit' => EditSaasTenantSubscription::route('/{record}/edit'),
        ];
    }
}
