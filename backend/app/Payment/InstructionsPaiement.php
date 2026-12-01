<?php

namespace App\Payment;

/**
 * Instructions renvoyées à l'app après le lancement d'un paiement.
 */
final readonly class InstructionsPaiement
{
    public const TYPE_SIMULATION = 'simulation';

    public const TYPE_MANUEL = 'manuel';

    public const TYPE_REDIRECTION = 'redirection';

    public function __construct(
        public string $type,
        public string $message,
        public ?string $url = null,
    ) {}

    /**
     * @return array{type: string, message: string, url: string|null}
     */
    public function toArray(): array
    {
        return ['type' => $this->type, 'message' => $this->message, 'url' => $this->url];
    }
}
