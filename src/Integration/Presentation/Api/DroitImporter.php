<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Presentation\Api;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** Même droit IMPORTER que l'écran (ImportVoter) ; l'expression `security:` d'API Platform exigerait symfony/expression-language. */
final readonly class DroitImporter
{
    public function __construct(private AuthorizationCheckerInterface $autorisations) {}

    /** @throws AccessDeniedException */
    public function exiger(): void
    {
        if (!$this->autorisations->isGranted('IMPORTER')) {
            throw new AccessDeniedException();
        }
    }
}
