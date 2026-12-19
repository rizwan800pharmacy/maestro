<?php

namespace App\Filament\Resources\SaasTenants\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SaasTenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->required()
                    ->maxLength(100)
                    ->rule('alpha_dash:ascii')
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->required()
                    ->maxLength(191),
                Select::make('status')
                    ->required()
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'suspended' => 'Suspended',
                    ])
                    ->default('active'),
                Toggle::make('is_default')
                    ->required(),
                TextInput::make('timezone')
                    ->required()
                    ->maxLength(64)
                    ->default('Asia/Dubai'),
                TextInput::make('locale')
                    ->required()
                    ->maxLength(16)
                    ->default('en'),
                Select::make('db_mode')
                    ->options(['shared' => 'Shared', 'dedicated' => 'Dedicated'])
                    ->default('shared')
                    ->live()
                    ->required(),
                TextInput::make('db_host')
                    ->maxLength(255)
                    ->rule('required_if:db_mode,dedicated'),
                TextInput::make('db_port')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(65535)
                    ->rule('required_if:db_mode,dedicated'),
                TextInput::make('db_name')
                    ->maxLength(191)
                    ->rule('required_if:db_mode,dedicated'),
                TextInput::make('db_user')
                    ->maxLength(191)
                    ->rule('required_if:db_mode,dedicated'),
                TextInput::make('db_password_enc')
                    ->password()
                    ->revealable()
                    ->rule('required_if:db_mode,dedicated'),
                KeyValue::make('db_options')
                    ->helperText('Optional key/value DB connection options.')
                    ->columnSpanFull(),
                TextInput::make('wa_business_account_id')
                    ->label('WhatsApp Business Account ID')
                    ->maxLength(64),
                TextInput::make('wa_phone_number_id')
                    ->label('WhatsApp Phone Number ID')
                    ->maxLength(64),
                TextInput::make('wa_verify_token')
                    ->label('WhatsApp Verify Token')
                    ->maxLength(191),
                TextInput::make('wa_app_secret')
                    ->label('WhatsApp App Secret')
                    ->password()
                    ->revealable()
                    ->maxLength(191),
                TextInput::make('wa_access_token')
                    ->label('WhatsApp Access Token')
                    ->password()
                    ->revealable()
                    ->columnSpanFull(),
                Textarea::make('inbound_keywords_text')
                    ->label('Inbound Routing Keywords')
                    ->helperText('One keyword or phrase per line. Used to route shared WhatsApp inquiries to the correct company.')
                    ->rows(4)
                    ->columnSpanFull(),
                TextInput::make('inbound_route_priority')
                    ->label('Inbound Routing Priority')
                    ->numeric()
                    ->default(0)
                    ->helperText('Higher numbers win when multiple companies match the same inbound text.'),
                Toggle::make('is_inbound_default')
                    ->label('Default Inbound Company')
                    ->helperText('Used when no keyword match is found for the shared WhatsApp number.'),
            ]);
    }
}
