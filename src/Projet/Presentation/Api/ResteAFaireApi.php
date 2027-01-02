<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Domain\ResteAFaire;

/**
 * Reste à faire d'un lot, en jours : historique en ajout seul (la dernière saisie fait foi). Mêmes handlers et mêmes droits
 * (ProjetVoter) que le composant SaisieResteAFaire de la fiche projet. Saisie réservée au chef de projet du projet.
 */
#[ApiResource(
    uriTemplate: '/lots/{lotId}/restes-a-faire',
    shortName: 'ResteAFaire',
    operations: [
        new GetCollection(
            provider: ResteAFaireProvider::class,
            paginationEnabled: false,
            uriVariables: ['lotId'],
            openapi: new Operation(
                summary: 'Historique des restes à faire d\'un lot, la saisie la plus récente en premier',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '403' => new Response('Lot d\'un projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                    '404' => new Response('Lot inconnu : problème RFC 9457.'),
                ],
            ),
        ),
        new Post(
            read: false,
            deserialize: false,
            validate: false,
            processor: SaisirResteAFaireProcessor::class,
            uriVariables: ['lotId'],
            status: 201,
            openapi: new Operation(
                summary: 'Saisit le reste à faire d\'un lot (ajoute une saisie, n\'en écrase aucune)',
                description: 'L\'atterrissage du projet est recalculé : `GET /api/v1/projets/{id}/indicateurs` reflète la saisie.',
                requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['jours'],
                    'properties' => [
                        'jours' => ['type' => 'string', 'example' => '12.5', 'description' => 'Jours restants, décimal positif ou nul (deux décimales au plus).'],
                        'commentaire' => ['type' => 'string', 'maxLength' => 500],
                        'profil' => ['type' => 'string', 'example' => 'qa', 'description' => 'Code d\'un profil du référentiel (ADR-014) : le reste à faire est saisi par lot et profil, la dernière saisie de chaque couple fait foi. Sans profil, la saisie reste « non ventilée » et n\'est plus comptée dès que le lot a une saisie par profil.'],
                    ],
                ]]])),
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Lot d\'un projet qui n\'est pas celui de la personne connectée, ou profil sans droit de saisie : problème RFC 9457.'),
                    '404' => new Response('Lot inconnu : problème RFC 9457.'),
                    '422' => new Response('Valeur négative ou non numérique, profil hors référentiel, commentaire trop long ou corps invalide : problème RFC 9457 qui désigne le champ, rien n\'est écrit.'),
                ],
            ),
        ),
    ],
)]
final readonly class ResteAFaireApi
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $lotId,
        public string $jours,
        public ?string $commentaire,
        public string $saisiPar,
        public \DateTimeImmutable $saisiLe,
        public ?string $profil = null,
    ) {}

    public static function depuis(ResteAFaire $saisie): self
    {
        return new self($saisie->id, $saisie->lotId, $saisie->jours, $saisie->commentaire, $saisie->saisiPar, $saisie->saisiLe, $saisie->profilCode);
    }
}
