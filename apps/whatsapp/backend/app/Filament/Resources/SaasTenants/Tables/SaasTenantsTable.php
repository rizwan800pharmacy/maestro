<?php

namespace App\Filament\Resources\SaasTenants\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SaasTenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                IconColumn::make('is_default')
                    ->boolean(),
                TextColumn::make('timezone')
                    ->searchable(),
                TextColumn::make('locale')
                    ->searchable(),
                IconColumn::make('is_inbound_default')
                    ->label('Inbound Default')
                    ->boolean(),
                TextColumn::make('inbound_route_priority')
                    ->label('Route Priority')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('inbound_keywords_text')
                    ->label('Inbound Keywords')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('db_mode')
                    ->badge(),
                TextColumn::make('db_host')
                    ->searchable(),
                TextColumn::make('db_port')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('db_name')
                    ->searchable(),
                TextColumn::make('db_user')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'suspended' => 'Suspended',
                    ]),
                SelectFilter::make('db_mode')
                    ->options([
                        'shared' => 'Shared',
                        'dedicated' => 'Dedicated',
                    ]),
                TernaryFilter::make('is_default')
                    ->label('Default tenant'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
