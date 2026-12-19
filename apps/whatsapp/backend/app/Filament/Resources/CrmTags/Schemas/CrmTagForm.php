<?php

namespace App\Filament\Resources\CrmTags\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CrmTagForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tenant_id')
                    ->relationship('tenant', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->native(false),
                TextInput::make('name')
                    ->required()
                    ->maxLength(191),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(191),
                TextInput::make('color')
                    ->maxLength(32)
                    ->placeholder('#3B82F6'),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Toggle::make('enabled')
                    ->default(true)
                    ->required(),
            ]);
    }
}
