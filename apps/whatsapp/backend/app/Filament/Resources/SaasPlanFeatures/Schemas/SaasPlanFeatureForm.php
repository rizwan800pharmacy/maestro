<?php

namespace App\Filament\Resources\SaasPlanFeatures\Schemas;

use App\Support\FeatureKeys;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SaasPlanFeatureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('plan_id')
                    ->relationship('plan', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->native(false),
                Select::make('feature_key')
                    ->required()
                    ->options(FeatureKeys::options())
                    ->searchable()
                    ->native(false)
                    ->helperText('Each feature can appear once per plan (unique pair).'),
                Toggle::make('enabled')
                    ->required(),
            ]);
    }
}
