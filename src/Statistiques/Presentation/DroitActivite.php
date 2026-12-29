<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Presentation;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** Même droit (ActiviteVoter) pour la carte de l'accueil et pour l'API. */
final readonly class DroitActivite
{
    public function __construct(private AuthorizationCheckerInterface $autorisations) {}

    /** @throws AccessDeniedException */
    public function exigerVoir(): void
    {
        if (!$this->autorisations->isGranted('ACTIVITE_VOIR')) {
            throw new AccessDeniedException();
        }
    }
}
