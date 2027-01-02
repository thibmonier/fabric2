<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Domain\Ia\ElementPreparation;
use App\Projet\Domain\Ia\PreparationPoint;

/**
 * Préparation du point CP / DP par l'IA : au plus dix éléments, chacun tiré d'une note ou d'un risque du projet (sa source), jamais une donnée
 * établie. Rien n'est enregistré ni publié : le directeur valide. Mêmes handler et même droit (PROJET_PREPARER_POINT) que l'écran.
 */
#[ApiResource(
    uriTemplate: '/projets/{projetId}/preparation-point',
    shortName: 'PreparationPoint',
    operations: [new Post(
        read: false,
        deserialize: false,
        validate: false,
        processor: PreparationPointProcessor::class,
        uriVariables: ['projetId'],
        status: 200,
        openapi: new Operation(
            summary: 'Prépare le point CP / DP du projet (proposition de l\'IA, à valider)',
            description: 'Corps JSON vide (`{}`), `Content-Type: application/json` exigé. Envoie à l\'IA les notes des quatre dernières semaines et les risques ouverts du projet, pseudonymisés : noms de personnes, de projet et de client remplacés par un code, suites de chiffres masquées, ni auteur, ni responsable, ni coût. L\'IA cite la source de chaque élément (`source.type` = `note` ou `risque`, `source.id`) ; un élément sans source valide est écarté et compté dans `ecartes`. Au plus dix éléments. Adaptateur simulé par défaut (`simulation` = true) ; réel seulement si la fonction est activée et la clé présente. Plafond de vingt appels par jour et par profil, partagé avec la synthèse du point hebdomadaire. Sans note ni risque, la réponse est vide et aucun appel n\'est émis. Rien n\'est enregistré.',
            responses: [
                '200' => new Response('Proposition (`etat` = `proposition_a_valider`), éventuellement sans élément.'),
                '401' => new Response('Aucune session : problème RFC 9457.'),
                '403' => new Response('Projet visible mais préparation non permise (administrateur : il lit sans écrire ni déclencher d\'appel IA) : problème RFC 9457, aucun appel.'),
                '404' => new Response('Projet inconnu, hors du périmètre ou profil sans droit de préparation (chef de projet compris) : même réponse, problème RFC 9457.'),
                '415' => new Response('Content-Type différent de `application/json` : problème RFC 9457.'),
                '429' => new Response('Plafond de vingt appels par jour atteint : aucun appel envoyé, problème RFC 9457.'),
                '502' => new Response('Le fournisseur d\'IA est indisponible, a refusé la demande ou a rendu une réponse illisible : problème RFC 9457, sans contenu ni clé.'),
                '503' => new Response('Fonction coupée (IA_ACTIVE différent de 1) : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class PreparationPointApi
{
    /** @param list<array{type: string, libelleType: string, texte: string, source: array{type: string, id: string}}> $elements */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $projetId,
        public string $etat,
        public string $libelle,
        public bool $simulation,
        public int $ecartes,
        public array $elements,
    ) {}

    public static function depuis(string $projetId, PreparationPoint $preparation): self
    {
        return new self(
            $projetId,
            PreparationPoint::ETAT,
            PreparationPoint::LIBELLE,
            $preparation->simulation,
            $preparation->ecartes,
            array_map(static fn(ElementPreparation $e): array => [
                'type' => $e->type->value,
                'libelleType' => $e->type->libelle(),
                'texte' => $e->texte,
                'source' => ['type' => $e->source->type->value, 'id' => $e->source->id],
            ], $preparation->elements),
        );
    }
}
