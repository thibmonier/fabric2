<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Domain\ProjetConsomme;

/** Projets du périmètre de la personne connectée (CP : les siens, DP : tous) avec leur consommé en jours. Mêmes droits et même requête que l'écran. */
#[ApiResource(
    uriTemplate: '/projets',
    shortName: 'Projet',
    operations: [
        new GetCollection(
            provider: ProjetProvider::class,
            paginationEnabled: false,
            openapi: new Operation(
                summary: 'Mes projets avec leur consommé, triés par nom (projets terminés compris)',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '403' => new Response('Profil sans accès aux projets (administrateur) : problème RFC 9457.'),
                ],
            ),
        ),
        new Get(
            uriTemplate: '/projets/{id}',
            provider: ProjetProvider::class,
            openapi: new Operation(
                summary: 'Un projet et son consommé',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                    '404' => new Response('Projet inconnu : problème RFC 9457.'),
                ],
            ),
        ),
    ],
)]
final readonly class ProjetApi
{
    /** @param string $consomme jours consommés (somme des temps), décimal en texte avec deux décimales et un point */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $code,
        public string $nom,
        public string $client,
        public string $type,
        public string $chefProjet,
        public string $consomme,
    ) {}

    public static function depuis(ProjetConsomme $projet): self
    {
        return new self($projet->id, $projet->code, $projet->nom, $projet->client, $projet->type, $projet->chefProjet, $projet->consomme);
    }
}
