<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Presentation;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** Même droit (BuVoter) pour le bloc de l'accueil, le détail d'un chiffre et l'API. */
final readonly class DroitChiffresBu
{
    public function __construct(private AuthorizationCheckerInterface $autorisations) {}

    /** @throws AccessDeniedException */
    public function exigerVoir(): void
    {
        if (!$this->autorisations->isGranted('BU_VOIR_CHIFFRES')) {
            throw new AccessDeniedException();
        }
    }
}
