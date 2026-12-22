<?php

namespace App\Exceptions;

use DomainException;

/**
 * Question refusée dans le mini-test ; le message est destiné à l'administrateur.
 */
class MiniTestException extends DomainException {}
