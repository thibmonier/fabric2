<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Presentation;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** Même droit (BuVoter, directeur et administrateur) pour l'écran « Staffing et ressources » et pour l'API. */
final readonly class DroitStaffingBu
{
    public function __construct(private AuthorizationCheckerInterface $autorisations) {}

    /** @throws AccessDeniedException */
    public function exigerVoir(): void
    {
        if (!$this->peutVoir()) {
            throw new AccessDeniedException();
        }
    }

    /** Sans lever d'exception : le menu n'affiche l'entrée qu'à qui peut ouvrir l'écran. */
    public function peutVoir(): bool
    {
        return $this->autorisations->isGranted('BU_VOIR_STAFFING');
    }
}
