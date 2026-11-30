<?php

namespace App\Exceptions;

use DomainException;

class ImageOriginaleProtegeeException extends DomainException
{
    public function __construct()
    {
        parent::__construct("L'image originale d'une question ne peut jamais être supprimée (§9.3).");
    }
}
