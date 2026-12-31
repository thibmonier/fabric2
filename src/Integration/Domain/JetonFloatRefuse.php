<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Domain;

/** Float a refusé le jeton (401) ou aucun jeton n'est configuré. Le message ne contient jamais le jeton. */
final class JetonFloatRefuse extends \DomainException
{
    /** Aucun jeton configuré hors dev, test et démonstration : le jeu fictif ne doit jamais entrer dans une base réelle. */
    public static function absent(): self
    {
        return new self('Aucun jeton Float configuré : définir la variable FLOAT_API_TOKEN (le jeu fictif n\'est disponible qu\'en dev, test et démonstration).');
    }

    public static function refuse(): self
    {
        return new self('Float a refusé le jeton d\'accès (401) : vérifier la variable FLOAT_API_TOKEN.');
    }
}
