<?php

namespace App\Filament\Resources\Questions\Concerns;

use App\Enums\Lettre;
use App\Exceptions\QuestionIncoherenteException;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Partagé par CreateQuestion / EditQuestion :
 * - normalise les données du formulaire (réponses C/D vides retirées, zone vide → null) ;
 * - transforme une QuestionIncoherenteException (levée par le modèle) en erreurs de formulaire.
 */
trait EnregistreQuestion
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normaliserQuestion(array $data): array
    {
        $reponses = [];
        foreach (Lettre::valeurs() as $lettre) {
            $texte = trim((string) ($data['reponses'][$lettre] ?? ''));
            if ($texte !== '') {
                $reponses[$lettre] = $texte;
            }
        }
        $data['reponses'] = $reponses;

        $data['corrige'] = array_values(array_map('strval', (array) ($data['corrige'] ?? [])));

        $zone = (array) ($data['zone'] ?? []);
        $zone = array_map(fn ($v) => ($v === null || $v === '') ? null : $v + 0, array_intersect_key($zone, array_flip(['x', 'y', 'l', 'h'])));
        $data['zone'] = array_filter($zone, fn ($v) => $v !== null) === []
            ? null
            : ['x' => $zone['x'] ?? null, 'y' => $zone['y'] ?? null, 'l' => $zone['l'] ?? null, 'h' => $zone['h'] ?? null];

        foreach (['indice', 'explication_simple', 'source'] as $champ) {
            if (array_key_exists($champ, $data) && blank($data[$champ])) {
                $data[$champ] = null;
            }
        }

        return $data;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $enregistrement
     * @return T
     */
    protected function enregistrerSansIncoherence(Closure $enregistrement): mixed
    {
        try {
            return $enregistrement();
        } catch (QuestionIncoherenteException $e) {
            Notification::make()
                ->danger()
                ->title('Question incohérente : rien n\'a été enregistré.')
                ->body(implode(' ', $e->erreurs))
                ->send();

            throw ValidationException::withMessages(self::erreursParChamp($e->erreurs));
        }
    }

    /**
     * Associe chaque message de CoherenceQuestion au champ du formulaire concerné.
     *
     * @param  list<string>  $erreurs
     * @return array<string, list<string>>
     */
    public static function erreursParChamp(array $erreurs): array
    {
        $parChamp = [];

        foreach ($erreurs as $message) {
            $champ = match (true) {
                str_contains($message, 'corrigé') => 'data.corrige',
                str_contains($message, 'zone') => 'data.zone.x',
                str_contains($message, 'xplication') => 'data.explication',
                (bool) preg_match('/réponse ([A-D])/u', $message, $m) => "data.reponses.{$m[1]}",
                default => 'data.reponses.A',
            };

            $parChamp[$champ][] = $message;
        }

        return $parChamp;
    }
}
