<?php

namespace App\Exceptions;

use DomainException;

class QuestionIncoherenteException extends DomainException
{
    /**
     * @param  list<string>  $erreurs
     */
    public function __construct(public readonly array $erreurs, public readonly ?string $reference = null)
    {
        $prefixe = $reference ? "Question {$reference} incohérente : " : 'Question incohérente : ';

        parent::__construct($prefixe.implode(' ', $erreurs));
    }
}
