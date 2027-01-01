<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\Besoin\BesoinVue;
use App\Projet\Domain\Besoin;

/**
 * Besoin de staffing déclaré par le chef de projet (profil, jours par semaine, période, certitude) et sa couverture.
 * Mêmes handlers et mêmes droits (ProjetVoter) que le composant DeclarationBesoin de l'écran Staffing du projet.
 */
#[ApiResource(
    shortName: 'Besoin',
    operations: [
        new GetCollection(
            uriTemplate: '/projets/{projetId}/besoins',
            provider: BesoinsProvider::class,
            paginationEnabled: false,
            uriVariables: ['projetId'],
            openapi: new Operation(
                summary: 'Besoins déclarés du projet et leur couverture (non couvert en jours, état)',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '403' => new Response('Projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                    '404' => new Response('Projet inconnu : problème RFC 9457.'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/projets/{projetId}/besoins',
            read: false,
            deserialize: false,
            validate: false,
            processor: DeclarerBesoinProcessor::class,
            uriVariables: ['projetId'],
            status: 201,
            openapi: new Operation(
                summary: 'Déclare un besoin de staffing (chef de projet du projet seulement)',
                description: 'Le besoin alimente le besoin non couvert du projet et l\'écran Staffing et ressources du directeur.',
                requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['profil', 'jours', 'du', 'au', 'certitude'],
                    'properties' => [
                        'profil' => ['type' => 'string', 'example' => 'dev_back', 'description' => 'Code d\'un profil connu.'],
                        'jours' => ['type' => 'number', 'minimum' => 0.5, 'maximum' => 5, 'multipleOf' => 0.5, 'example' => 3.5, 'description' => 'Jours par semaine.'],
                        'du' => ['type' => 'string', 'format' => 'date', 'example' => '2027-02-01'],
                        'au' => ['type' => 'string', 'format' => 'date', 'example' => '2027-02-26', 'description' => 'Le jour du début ou après.'],
                        'certitude' => ['type' => 'string', 'enum' => ['ferme', 'probable']],
                    ],
                ]]])),
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Projet qui n\'est pas celui de la personne connectée, ou profil sans droit de déclaration : problème RFC 9457.'),
                    '404' => new Response('Projet inconnu : problème RFC 9457.'),
                    '415' => new Response('Content-Type différent de application/json : problème RFC 9457 ; rien n\'est écrit.'),
                    '422' => new Response('Un champ manquant ou invalide, période de plus de 2 ans ou finissant dans plus de 3 ans, 50 besoins déjà déclarés : problème RFC 9457 dont le détail nomme chaque champ ; rien n\'est écrit.'),
                ],
            ),
        ),
        new Delete(
            uriTemplate: '/projets/{projetId}/besoins/{besoinId}',
            read: false,
            output: false,
            status: 204,
            processor: SupprimerBesoinProcessor::class,
            uriVariables: ['projetId', 'besoinId'],
            openapi: new Operation(
                summary: 'Supprime un besoin déclaré (chef de projet du projet seulement)',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Projet qui n\'est pas celui de la personne connectée : problème RFC 9457.'),
                    '404' => new Response('Projet ou besoin inconnu (un besoin d\'un autre projet est inconnu) : problème RFC 9457.'),
                ],
            ),
        ),
    ],
)]
final readonly class BesoinApi
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $projetId,
        public string $profil,
        public string $joursParSemaine,
        public string $du,
        public string $au,
        public string $certitude,
        public string $declarePar,
        public \DateTimeImmutable $declareLe,
        public ?string $nonCouvert = null,
        public ?string $etat = null,
    ) {}

    public static function depuis(Besoin $b): self
    {
        return new self($b->id, $b->projetId, $b->profil, $b->joursParSemaine, $b->du->format('Y-m-d'), $b->au->format('Y-m-d'), $b->certitude->value, $b->declarePar, $b->declareLe);
    }

    public static function depuisVue(BesoinVue $vue): self
    {
        $b = $vue->besoin;

        return new self($b->id, $b->projetId, $b->profil, $b->joursParSemaine, $b->du->format('Y-m-d'), $b->au->format('Y-m-d'), $b->certitude->value, $b->declarePar, $b->declareLe, $vue->nonCouvert->enTexte(), $vue->etat->value);
    }
}
