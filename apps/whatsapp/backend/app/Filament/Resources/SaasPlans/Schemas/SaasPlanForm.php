<?php

namespace App\Filament\Resources\SaasPlans\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SaasPlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required()
                    ->maxLength(100)
                    ->rule('alpha_dash:ascii')
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->required()
                    ->maxLength(191),
                TextInput::make('price_monthly')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->default(0.0),
                Toggle::make('is_active')
                    ->required(),
                KeyValue::make('limits_json')
                    ->helperText('Optional key/value limits.')
                    ->columnSpanFull(),
            ]);
    }
}
