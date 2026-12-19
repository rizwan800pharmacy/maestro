<?php

namespace App\Filament\Resources\SaasTenantFeatureOverrides;

use App\Filament\Resources\SaasTenantFeatureOverrides\Pages\CreateSaasTenantFeatureOverride;
use App\Filament\Resources\SaasTenantFeatureOverrides\Pages\EditSaasTenantFeatureOverride;
use App\Filament\Resources\SaasTenantFeatureOverrides\Pages\ListSaasTenantFeatureOverrides;
use App\Filament\Resources\SaasTenantFeatureOverrides\Schemas\SaasTenantFeatureOverrideForm;
use App\Filament\Resources\SaasTenantFeatureOverrides\Tables\SaasTenantFeatureOverridesTable;
use App\Models\SaasTenantFeatureOverride;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SaasTenantFeatureOverrideResource extends Resource
{
    protected static ?string $model = SaasTenantFeatureOverride::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|\UnitEnum|null $navigationGroup = 'SaaS Admin';

    protected static ?string $navigationLabel = 'Feature Overrides';

    protected static ?int $navigationSort = 50;

    public static function form(Schema $schema): Schema
    {
        return SaasTenantFeatureOverrideForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SaasTenantFeatureOverridesTable::configure($table);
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
            'index' => ListSaasTenantFeatureOverrides::route('/'),
            'create' => CreateSaasTenantFeatureOverride::route('/create'),
            'edit' => EditSaasTenantFeatureOverride::route('/{record}/edit'),
        ];
    }
}
