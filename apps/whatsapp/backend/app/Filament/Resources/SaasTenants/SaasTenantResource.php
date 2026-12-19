<?php

namespace App\Filament\Resources\SaasTenants;

use App\Filament\Resources\SaasTenants\Pages\CreateSaasTenant;
use App\Filament\Resources\SaasTenants\Pages\EditSaasTenant;
use App\Filament\Resources\SaasTenants\Pages\ListSaasTenants;
use App\Filament\Resources\SaasTenants\Schemas\SaasTenantForm;
use App\Filament\Resources\SaasTenants\Tables\SaasTenantsTable;
use App\Models\SaasTenant;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SaasTenantResource extends Resource
{
    protected static ?string $model = SaasTenant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'SaaS Admin';

    protected static ?string $navigationLabel = 'Tenants';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return SaasTenantForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SaasTenantsTable::configure($table);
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
            'index' => ListSaasTenants::route('/'),
            'create' => CreateSaasTenant::route('/create'),
            'edit' => EditSaasTenant::route('/{record}/edit'),
        ];
    }
}
