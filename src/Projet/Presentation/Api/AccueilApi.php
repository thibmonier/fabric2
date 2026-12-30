<?php

declare(strict_types=1);

// Story: US-017, US-018

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;

/** Ce que l'accueil montre en tête : le nombre de projets du périmètre, ses alertes prioritaires (cinq au plus, avec le total ouvert) et, pour le directeur seul, les décisions à prendre. */
#[ApiResource(
    uriTemplate: '/accueil',
    shortName: 'Accueil',
    operations: [new Get(
        provider: AccueilProvider::class,
        openapi: new Operation(
            summary: 'Accueil : nombre de projets, alertes prioritaires du périmètre et, pour le directeur, décisions à prendre (nul pour le chef de projet)',
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Profil sans accès aux projets (administrateur) : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class AccueilApi
{
    /**
     * @param array{total: int, alertes: list<AlerteApi>} $alertes
     * @param ?DecisionsApi                                $decisions bloc réservé au directeur (droit DECISIONS_VOIR) : nul pour le chef de projet
     */
    public function __construct(public int $projets, public array $alertes, public ?DecisionsApi $decisions = null) {}
}
