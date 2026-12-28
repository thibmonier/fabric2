<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Presentation;

use Symfony\Bundle\SecurityBundle\Security;

/** Le code de la personne connectée : l'auteur d'une saisie (historisation). */
final readonly class AuteurConnecte
{
    public function __construct(private Security $securite) {}

    public function code(): string
    {
        return $this->securite->getUser()?->getUserIdentifier() ?? throw new \LogicException('Aucune personne connectée.');
    }
}
