<?php

declare(strict_types=1);

// Story: US-066

namespace App\Statistiques\Domain;

/**
 * Valeur de filtre hors liste fermée. `getMessage()` cite les codes de l'adresse (422 de l'API, inchangée) ; `pourEcran()` cite les libellés que l'écran affiche.
 */
final class FiltreInconnu extends \InvalidArgumentException
{
    public function __construct(string $message, public readonly string $messagePourEcran)
    {
        parent::__construct($message);
    }

    /** Message lisible du bandeau « Filtre ignoré » : les libellés quand la liste les connaît, sinon le message de l'erreur. */
    public static function pourEcran(\InvalidArgumentException $erreur): string
    {
        return $erreur instanceof self ? $erreur->messagePourEcran : $erreur->getMessage();
    }
}
