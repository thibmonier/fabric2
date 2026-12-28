<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Presentation;

use Symfony\Bundle\SecurityBundle\Security;

/** Le code de la personne connectée : l'auteur d'une saisie de reste à faire (historisation). */
final readonly class AuteurConnecte
{
    public function __construct(private Security $securite) {}

    public function code(): string
    {
        return $this->securite->getUser()?->getUserIdentifier() ?? throw new \LogicException('Aucune personne connectée.');
    }
}
