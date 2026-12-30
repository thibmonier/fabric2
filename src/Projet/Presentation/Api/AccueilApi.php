<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;

/** Ce que l'accueil montre en tête : le nombre de projets du périmètre et ses alertes prioritaires (cinq au plus, avec le total ouvert). */
#[ApiResource(
    uriTemplate: '/accueil',
    shortName: 'Accueil',
    operations: [new Get(
        provider: AccueilProvider::class,
        openapi: new Operation(
            summary: 'Accueil : nombre de projets et alertes prioritaires du périmètre',
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Profil sans accès aux projets (administrateur) : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class AccueilApi
{
    /** @param array{total: int, alertes: list<AlerteApi>} $alertes */
    public function __construct(public string $profil, public int $projets, public array $alertes) {}
}
