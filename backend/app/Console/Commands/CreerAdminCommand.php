<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Crée (ou promeut) un compte admin du back-office. Aucun mot de passe n'est écrit dans le code :
 * il est soit saisi (--demander), soit généré puis affiché une seule fois.
 */
class CreerAdminCommand extends Command
{
    protected $signature = 'trajectoire:admin
        {email : Adresse e-mail du compte admin}
        {--nom= : Nom affiché (par défaut : partie avant le @)}
        {--demander : Saisir le mot de passe au clavier au lieu de le générer}
        {--reinitialiser : Si le compte existe déjà, lui attribuer un nouveau mot de passe}';

    protected $description = 'Crée un compte admin pour le back-office /admin (mot de passe affiché une seule fois).';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error("Adresse e-mail invalide : {$email}");

            return self::FAILURE;
        }

        $utilisateur = User::where('email', $email)->first();
        $existait = $utilisateur !== null;

        if ($existait && ! $this->option('reinitialiser')) {
            $utilisateur->forceFill(['est_admin' => true])->save();
            $this->info("Le compte {$email} existe déjà : il a maintenant accès à l'admin (mot de passe inchangé).");
            $this->line('Ajoutez --reinitialiser pour lui attribuer un nouveau mot de passe.');

            return self::SUCCESS;
        }

        $motDePasse = $this->option('demander') ? $this->demanderMotDePasse() : Str::password(16, symbols: false);

        if ($motDePasse === null) {
            return self::FAILURE;
        }

        $utilisateur ??= new User(['email' => $email]);
        $utilisateur->forceFill([
            'name' => $utilisateur->name ?: ((string) $this->option('nom') ?: Str::before($email, '@')),
            'password' => $motDePasse,
            'est_admin' => true,
            'email_verified_at' => $utilisateur->email_verified_at ?? now(),
        ])->save();

        $this->info($existait ? "Mot de passe réinitialisé pour {$email}." : "Compte admin créé : {$email}");

        if (! $this->option('demander')) {
            $this->newLine();
            $this->warn('Mot de passe (affiché une seule fois, notez-le maintenant) :');
            $this->line("  {$motDePasse}");
            $this->newLine();
        }

        $this->line('Connexion : '.rtrim((string) config('app.url'), '/').'/admin');

        return self::SUCCESS;
    }

    private function demanderMotDePasse(): ?string
    {
        $motDePasse = (string) $this->secret('Mot de passe (12 caractères minimum)');

        if (mb_strlen($motDePasse) < 12) {
            $this->error('Mot de passe trop court (12 caractères minimum).');

            return null;
        }

        if ($motDePasse !== (string) $this->secret('Confirmez le mot de passe')) {
            $this->error('Les deux saisies ne correspondent pas.');

            return null;
        }

        return $motDePasse;
    }
}
