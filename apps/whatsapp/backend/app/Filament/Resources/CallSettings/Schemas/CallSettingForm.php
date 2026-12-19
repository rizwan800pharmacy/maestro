<?php

namespace App\Filament\Resources\CallSettings\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CallSettingForm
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
                Toggle::make('enabled')
                    ->required()
                    ->default(false),
                Select::make('provider')
                    ->required()
                    ->options([
                        'aircall' => 'Aircall',
                    ])
                    ->default('aircall')
                    ->native(false),
                TextInput::make('aircall_account_id')
                    ->label('Aircall Account ID')
                    ->maxLength(64),
                TextInput::make('aircall_number_id')
                    ->label('Aircall Number ID')
                    ->maxLength(64),
                TextInput::make('api_base_url')
                    ->url()
                    ->maxLength(255)
                    ->default('https://api.aircall.io/v1'),
                TextInput::make('api_token_enc')
                    ->label('API Token')
                    ->password()
                    ->revealable()
                    ->columnSpanFull(),
                TextInput::make('webhook_secret_enc')
                    ->label('Webhook Secret')
                    ->password()
                    ->revealable()
                    ->columnSpanFull(),
                KeyValue::make('settings_json')
                    ->helperText('Optional provider-specific call settings.')
                    ->columnSpanFull(),
                Select::make('updated_by')
                    ->relationship('updatedBy', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false),
            ]);
    }
}

