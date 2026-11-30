<?php

namespace App\Exceptions;

use DomainException;

/**
 * Passage de statut refusé (§9.4 : brouillon → vérifié → publié). Le message est affichable tel quel.
 */
class TransitionStatutInterditeException extends DomainException {}
