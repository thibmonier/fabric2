<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Presentation;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/** Même droit (EcartsSourcesVoter) pour l'écran et l'API : qui ne peut pas lire les écarts reçoit 404, comme pour le hors périmètre (décision du PO). */
final readonly class DroitEcarts
{
    public function __construct(private AuthorizationCheckerInterface $autorisations) {}

    /** @throws NotFoundHttpException */
    public function exiger(): void
    {
        if (!$this->autorisations->isGranted('INTEGRATION_ECARTS')) {
            throw new NotFoundHttpException();
        }
    }
}
