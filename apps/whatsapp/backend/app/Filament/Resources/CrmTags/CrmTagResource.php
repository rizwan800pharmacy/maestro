<?php

namespace App\Filament\Resources\CrmTags;

use App\Filament\Resources\CrmTags\Pages\CreateCrmTag;
use App\Filament\Resources\CrmTags\Pages\EditCrmTag;
use App\Filament\Resources\CrmTags\Pages\ListCrmTags;
use App\Filament\Resources\CrmTags\Schemas\CrmTagForm;
use App\Filament\Resources\CrmTags\Tables\CrmTagsTable;
use App\Models\CrmTag;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CrmTagResource extends Resource
{
    protected static ?string $model = CrmTag::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function form(Schema $schema): Schema
    {
        return CrmTagForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CrmTagsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCrmTags::route('/'),
            'create' => CreateCrmTag::route('/create'),
            'edit' => EditCrmTag::route('/{record}/edit'),
        ];
    }
}
