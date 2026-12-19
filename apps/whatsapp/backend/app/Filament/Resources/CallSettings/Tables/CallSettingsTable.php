<?php

namespace App\Filament\Resources\CallSettings\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CallSettingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tenant.name')
                    ->label('Tenant')
                    ->searchable(),
                IconColumn::make('enabled')
                    ->boolean(),
                TextColumn::make('provider')
                    ->badge(),
                TextColumn::make('aircall_account_id')
                    ->label('Aircall Account')
                    ->searchable(),
                TextColumn::make('aircall_number_id')
                    ->label('Aircall Number')
                    ->searchable(),
                TextColumn::make('api_base_url')
                    ->limit(40)
                    ->searchable(),
                TextColumn::make('updatedBy.name')
                    ->label('Updated By')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('provider')
                    ->options([
                        'aircall' => 'Aircall',
                    ]),
                SelectFilter::make('enabled')
                    ->options([
                        '1' => 'Enabled',
                        '0' => 'Disabled',
                    ]),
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

