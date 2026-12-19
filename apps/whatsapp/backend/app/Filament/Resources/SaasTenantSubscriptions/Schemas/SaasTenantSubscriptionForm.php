<?php

namespace App\Filament\Resources\SaasTenantSubscriptions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class SaasTenantSubscriptionForm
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
                Select::make('plan_id')
                    ->relationship('plan', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->native(false),
                Select::make('status')
                    ->required()
                    ->options([
                        'active' => 'Active',
                        'trialing' => 'Trialing',
                        'past_due' => 'Past Due',
                        'canceled' => 'Canceled',
                        'expired' => 'Expired',
                    ])
                    ->default('active'),
                DateTimePicker::make('starts_at')
                    ->seconds(false),
                DateTimePicker::make('ends_at')
                    ->seconds(false)
                    ->rule('after_or_equal:starts_at'),
                KeyValue::make('billing_meta_json')
                    ->helperText('Optional billing metadata key/value pairs.')
                    ->columnSpanFull(),
            ]);
    }
}
