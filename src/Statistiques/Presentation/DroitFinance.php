<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Presentation;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** Même droit (BuVoter) pour l'écran Finance et l'API : le directeur et l'administrateur. */
final readonly class DroitFinance
{
    public function __construct(private AuthorizationCheckerInterface $autorisations) {}

    /** @throws AccessDeniedException */
    public function exigerVoir(): void
    {
        if (!$this->autorisations->isGranted('BU_VOIR_FINANCE')) {
            throw new AccessDeniedException();
        }
    }
}
