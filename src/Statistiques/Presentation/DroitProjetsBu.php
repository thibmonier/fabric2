<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Presentation;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** Même droit (BuVoter) pour le dashboard Projets et l'API : le directeur et l'administrateur. */
final readonly class DroitProjetsBu
{
    public function __construct(private AuthorizationCheckerInterface $autorisations) {}

    /** @throws AccessDeniedException */
    public function exigerVoir(): void
    {
        if (!$this->autorisations->isGranted('BU_VOIR_PROJETS')) {
            throw new AccessDeniedException();
        }
    }
}
