<?php

namespace App\Filament\Resources\Questions\RelationManagers;

use App\Enums\OrigineImage;
use App\Models\Question;
use App\Models\QuestionImage;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Historique des versions d'image d'une question (§9.5) : rien n'est jamais supprimé,
 * on ajoute une version ou on réactive une version précédente.
 */
class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    /** Disque et dossier de transit des fichiers téléversés avant copie par Question::ajouterImage(). */
    private const DISQUE_TRANSIT = 'local';

    private const DOSSIER_TRANSIT = 'televersements-images';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'Images (historique des versions)';
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('version')
            ->defaultSort('version', 'desc')
            ->paginated(false)
            ->columns([
                ImageColumn::make('chemin')
                    ->label('Aperçu')
                    ->disk(QuestionImage::DISQUE)
                    ->imageHeight(80),
                TextColumn::make('version')
                    ->label('Version')
                    ->formatStateUsing(fn (int $state): string => "v{$state}"),
                TextColumn::make('origine')
                    ->label('Origine')
                    ->badge(),
                TextColumn::make('auteur')
                    ->label('Auteur')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i'),
                IconColumn::make('est_active')
                    ->label('Active')
                    ->boolean(),
                TextColumn::make('chemin')
                    ->label('Fichier')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Action::make('nouvelleVersion')
                    ->label('Téléverser une nouvelle version')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->modalHeading('Nouvelle version de l\'image')
                    ->modalDescription('La nouvelle image devient l\'image active. Les versions précédentes (dont l\'originale) restent dans l\'historique.')
                    ->schema([
                        FileUpload::make('fichier')
                            ->label('Image')
                            ->image()
                            ->disk(self::DISQUE_TRANSIT)
                            ->directory(self::DOSSIER_TRANSIT)
                            ->maxSize(10240)
                            ->required(),
                        Select::make('origine')
                            ->label('Origine')
                            ->options([
                                OrigineImage::Amelioree->value => OrigineImage::Amelioree->libelle(),
                                OrigineImage::PhotoBurkina->value => OrigineImage::PhotoBurkina->libelle(),
                            ])
                            ->default(OrigineImage::Amelioree->value)
                            ->required(),
                        TextInput::make('auteur')
                            ->label('Auteur')
                            ->default(fn (): ?string => Auth::user()?->name)
                            ->maxLength(255),
                    ])
                    ->action(function (array $data): void {
                        /** @var Question $question */
                        $question = $this->getOwnerRecord();
                        $disque = Storage::disk(self::DISQUE_TRANSIT);
                        $fichier = (string) $data['fichier'];

                        try {
                            $image = $question->ajouterImage(
                                $disque->path($fichier),
                                OrigineImage::from((string) $data['origine']),
                                filled($data['auteur'] ?? null) ? (string) $data['auteur'] : null,
                            );
                        } finally {
                            $disque->delete($fichier);
                        }

                        Notification::make()
                            ->success()
                            ->title("Version v{$image->version} ajoutée et activée.")
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('reactiver')
                    ->label('Réactiver')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('warning')
                    ->visible(fn (QuestionImage $record): bool => ! $record->est_active)
                    ->requiresConfirmation()
                    ->modalHeading(fn (QuestionImage $record): string => "Réactiver la version v{$record->version} ?")
                    ->modalDescription('Elle redevient l\'image affichée dans l\'app. Aucune version n\'est supprimée.')
                    ->action(function (QuestionImage $record): void {
                        /** @var Question $question */
                        $question = $this->getOwnerRecord();
                        $question->activerImage($record);

                        Notification::make()
                            ->success()
                            ->title("Version v{$record->version} réactivée.")
                            ->send();
                    }),
            ]);
    }
}
