<?php

namespace App\Filament\Resources\Panneaux;

use App\Filament\Resources\Panneaux\Pages\ManagePanneaux;
use App\Filament\Resources\Panneaux\Schemas\PanneauFormulaire;
use App\Models\Panneau;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PanneauResource extends Resource
{
    protected static ?string $model = Panneau::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'Référentiels';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'panneau';

    protected static ?string $pluralModelLabel = 'panneaux';

    protected static ?string $slug = 'panneaux';

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(PanneauFormulaire::composants());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->modifyQueryUsing(fn ($query) => $query->withCount('questions'))
            ->columns([
                ImageColumn::make('image')
                    ->label('Image')
                    ->disk('public'),
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nom')
                    ->label('Nom')
                    ->searchable(),
                TextColumn::make('signification')
                    ->label('Signification')
                    ->limit(60)
                    ->toggleable(),
                TextColumn::make('questions_count')
                    ->label('Questions')
                    ->numeric()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Les questions liées à ce panneau perdront leur panneau (elles ne sont pas supprimées).'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePanneaux::route('/'),
        ];
    }
}
