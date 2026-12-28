<?php

declare(strict_types=1);

namespace App\Shared\Presentation;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

// Sonde de disponibilité du conteneur (HEALTHCHECK Docker, plateforme). Volontairement sans accès à la base.
final readonly class SanteController
{
    #[Route('/sante', name: 'sante', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse(['statut' => 'ok']);
    }
}
