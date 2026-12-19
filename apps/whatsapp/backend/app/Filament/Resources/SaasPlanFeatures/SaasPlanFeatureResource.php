<?php

namespace App\Filament\Resources\SaasPlanFeatures;

use App\Filament\Resources\SaasPlanFeatures\Pages\CreateSaasPlanFeature;
use App\Filament\Resources\SaasPlanFeatures\Pages\EditSaasPlanFeature;
use App\Filament\Resources\SaasPlanFeatures\Pages\ListSaasPlanFeatures;
use App\Filament\Resources\SaasPlanFeatures\Schemas\SaasPlanFeatureForm;
use App\Filament\Resources\SaasPlanFeatures\Tables\SaasPlanFeaturesTable;
use App\Models\SaasPlanFeature;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SaasPlanFeatureResource extends Resource
{
    protected static ?string $model = SaasPlanFeature::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|\UnitEnum|null $navigationGroup = 'SaaS Admin';

    protected static ?string $navigationLabel = 'Plan Features';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return SaasPlanFeatureForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SaasPlanFeaturesTable::configure($table);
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
            'index' => ListSaasPlanFeatures::route('/'),
            'create' => CreateSaasPlanFeature::route('/create'),
            'edit' => EditSaasPlanFeature::route('/{record}/edit'),
        ];
    }
}
