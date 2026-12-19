<?php

namespace App\Filament\Resources\SaasTenantFeatureOverrides\Schemas;

use App\Support\FeatureKeys;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SaasTenantFeatureOverrideForm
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
                Select::make('feature_key')
                    ->required()
                    ->options(FeatureKeys::options())
                    ->searchable()
                    ->native(false)
                    ->helperText('Override takes precedence over plan features.'),
                Toggle::make('enabled')
                    ->required(),
            ]);
    }
}
