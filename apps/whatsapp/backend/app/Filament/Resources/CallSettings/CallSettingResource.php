<?php

namespace App\Filament\Resources\CallSettings;

use App\Filament\Resources\CallSettings\Pages\CreateCallSetting;
use App\Filament\Resources\CallSettings\Pages\EditCallSetting;
use App\Filament\Resources\CallSettings\Pages\ListCallSettings;
use App\Filament\Resources\CallSettings\Schemas\CallSettingForm;
use App\Filament\Resources\CallSettings\Tables\CallSettingsTable;
use App\Models\CallSetting;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CallSettingResource extends Resource
{
    protected static ?string $model = CallSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|\UnitEnum|null $navigationGroup = 'SaaS Admin';

    protected static ?string $navigationLabel = 'Call Settings';

    protected static ?int $navigationSort = 25;

    public static function form(Schema $schema): Schema
    {
        return CallSettingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CallSettingsTable::configure($table);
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
            'index' => ListCallSettings::route('/'),
            'create' => CreateCallSetting::route('/create'),
            'edit' => EditCallSetting::route('/{record}/edit'),
        ];
    }
}

