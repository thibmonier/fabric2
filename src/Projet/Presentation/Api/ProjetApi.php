<?php

declare(strict_types=1);

// Story: US-003, US-031, US-016

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\ListerProjets\ProjetListe;
use App\Projet\Application\SanteProjet\SanteDuProjet;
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
                summary: 'Mes projets avec leur consommé, avec leurs indicateurs, triés par dérive décroissante (non calculable en dernier ; projets terminés compris)',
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
    /**
     * @param string $consomme jours consommés (somme des temps), décimal en texte avec deux décimales et un point
     * @param ?array{vendu: string, resteAFaire: ?string, atterrissage: ?string, derive: array{jours: ?string, pourcentage: ?string}, margeATerminaison: array{pourcentage: ?string, statut: string, raison: ?string}} $indicateurs
     *        indicateurs de la fiche, en jours et en % (mêmes valeurs que la fiche) : présents dans la liste, absents du détail ; une marge masquée n'a ni valeur ni terme et dit `raison`
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $code,
        public string $nom,
        public string $client,
        public string $type,
        public string $chefProjet,
        public string $consomme,
        public ?array $indicateurs = null,
        #[ApiProperty(description: 'Santé calculée par le moteur d\'alertes : vert, orange ou rouge ; nulle tant que le projet n\'a jamais été évalué.')]
        public ?string $statutCalcule = null,
        #[ApiProperty(description: 'Vrai si le projet est rouge sans point hebdomadaire enregistré cette semaine (« Aucune analyse du chef de projet »).')]
        public bool $sansAnalyse = false,
    ) {}

    public static function depuis(ProjetConsomme $projet, ?SanteDuProjet $sante = null): self
    {
        return new self($projet->id, $projet->code, $projet->nom, $projet->client, $projet->type, $projet->chefProjet, $projet->consomme, null, $sante?->statut->value, $sante->sansAnalyse ?? false);
    }

    public static function depuisListe(ProjetListe $ligne): self
    {
        $projet = $ligne->projet;
        $i = $ligne->indicateurs;

        return new self($projet->id, $projet->code, $projet->nom, $projet->client, $projet->type, $projet->chefProjet, $projet->consomme, [
            'vendu' => $i->venduJours,
            'resteAFaire' => $i->resteAFaireJours,
            'atterrissage' => $i->atterrissage->valeur,
            'derive' => ['jours' => $i->derive->valeur, 'pourcentage' => $i->derivePourcentage],
            'margeATerminaison' => ['pourcentage' => $i->margeATerminaison->valeur, 'statut' => $i->margeATerminaison->statut()->value, 'raison' => $i->margeATerminaison->raisonMasquage],
        ], $ligne->sante?->value, $ligne->sansAnalyse);
    }
}
