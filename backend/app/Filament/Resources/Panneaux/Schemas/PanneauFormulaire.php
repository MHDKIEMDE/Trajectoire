<?php

namespace App\Filament\Resources\Panneaux\Schemas;

use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/**
 * Champs d'un panneau, partagés par la ressource Panneaux et la création rapide depuis une question.
 */
class PanneauFormulaire
{
    /**
     * @return array<Component|Field>
     */
    public static function composants(): array
    {
        return [
            TextInput::make('code')
                ->label('Code')
                ->placeholder('A15b')
                ->required()
                ->maxLength(20)
                ->unique('panneaux', 'code', ignoreRecord: true),
            TextInput::make('nom')
                ->label('Nom')
                ->placeholder("Passage d'animaux sauvages")
                ->required()
                ->maxLength(255),
            Textarea::make('signification')
                ->label('Signification')
                ->required()
                ->rows(2)
                ->columnSpanFull(),
            FileUpload::make('image')
                ->label('Image du panneau')
                ->image()
                ->disk('public')
                ->directory('panneaux'),
        ];
    }
}
