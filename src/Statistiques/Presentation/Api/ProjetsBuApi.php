<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\Response;
use App\Statistiques\Application\ConsulterDashboardProjets\DashboardProjets;
use App\Statistiques\Application\ConsulterDashboardProjets\LigneProjets;
use App\Statistiques\Domain\HorsNuage;
use App\Statistiques\Domain\PointMargeDerive;
use App\Statistiques\Domain\Quantite;

/**
 * Dashboard Projets du directeur : projets par santé, atterrissage total face au vendu et dérive totale, marges agrégées face à la marge vendue, seuil de dérive,
 * les projets actifs (vendu, consommé, reste, atterrissage, dérive, marge finale, prochain jalon) triés par dérive décroissante et le nuage marge selon dérive.
 * Mêmes handler et droit (BuVoter : directeur et administrateur) que l'écran. Coûts masqués : `masque` donne le motif ; marges, marge finale et nuage sont nuls ou vides, la dérive reste.
 * Une valeur sans donnée est nulle, jamais un zéro inventé. Jours à deux décimales, marges et dérives en pourcentage à deux décimales.
 */
#[ApiResource(
    uriTemplate: '/bu/projets',
    shortName: 'ProjetsBu',
    operations: [new Get(
        provider: ProjetsBuProvider::class,
        openapi: new Operation(
            summary: 'Dashboard Projets : santé, dérive, marge selon la dérive et projets actifs',
            parameters: [
                new Parameter('sante', 'query', 'Santé d\'un projet : critique, a_surveiller ou sous_controle.', false, schema: ['type' => 'string', 'enum' => ['critique', 'a_surveiller', 'sous_controle']]),
                new Parameter('type', 'query', 'Type de projet : forfait ou regie.', false, schema: ['type' => 'string', 'enum' => ['forfait', 'regie']]),
                new Parameter('client', 'query', 'Identifiant d\'un client.', false, schema: ['type' => 'string', 'format' => 'uuid']),
                new Parameter('chefProjet', 'query', 'Code d\'un chef de projet.', false, schema: ['type' => 'string']),
            ],
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Réservé au directeur de projets et à l\'administrateur : problème RFC 9457.'),
                '422' => new Response('Santé, type, client ou chef de projet hors des valeurs admises : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class ProjetsBuApi
{
    /**
     * @param array{critiques: int, aSurveiller: int, sousControle: int, nonEvalues: int}                       $repartition
     * @param array{jours: ?string, vendu: ?string, sansResteAFaire: int, derive: ?string}                       $atterrissage
     * @param array{orange: string, rouge: string}                                                              $seuilsDerive
     * @param list<array<string, ?string>>                                                                      $projets
     * @param list<array{id: string, nom: string, derive: string, marge: string}>                                $nuage
     * @param list<array{id: string, nom: string, raison: string}>                                               $horsNuage
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public ?string $sante,
        public ?string $type,
        public ?string $client,
        public ?string $chefProjet,
        public ?string $masque,
        public array $repartition,
        public array $atterrissage,
        public ?string $margeATerminaison,
        public ?string $margeVendue,
        public array $seuilsDerive,
        public array $projets,
        public array $nuage,
        public array $horsNuage,
    ) {}

    public static function depuis(DashboardProjets $d): self
    {
        $texte = static fn(?Quantite $q): ?string => $q?->enTexte();

        return new self(
            'projets',
            $d->filtres->sante?->code(),
            $d->filtres->type,
            $d->filtres->client,
            $d->filtres->chefProjet,
            $d->masque,
            ['critiques' => $d->repartition->critiques, 'aSurveiller' => $d->repartition->aSurveiller, 'sousControle' => $d->repartition->sousControle, 'nonEvalues' => $d->repartition->nonEvalues],
            ['jours' => $texte($d->atterrissage->atterrissage), 'vendu' => $texte($d->atterrissage->vendu), 'sansResteAFaire' => $d->atterrissage->sansResteAFaire, 'derive' => $d->deriveTotale],
            $texte($d->margeATerminaison),
            $texte($d->margeVendue),
            ['orange' => $d->seuils->orange->enTexte(), 'rouge' => $d->seuils->rouge->enTexte()],
            array_map(self::projet(...), $d->lignes),
            array_map(static fn(PointMargeDerive $p): array => ['id' => $p->id, 'nom' => $p->nom, 'derive' => $p->derive, 'marge' => $p->marge->enTexte()], $d->nuage),
            array_map(static fn(HorsNuage $h): array => ['id' => $h->id, 'nom' => $h->nom, 'raison' => $h->raison], $d->horsNuage),
        );
    }

    /** @return array<string, ?string> */
    private static function projet(LigneProjets $l): array
    {
        $texte = static fn(?Quantite $q): ?string => $q?->enTexte();

        return [
            'id' => $l->id, 'nom' => $l->nom, 'client' => $l->client, 'chefProjet' => $l->chefProjet, 'type' => $l->type, 'sante' => $l->sante?->code(),
            'vendu' => $l->vendu->enTexte(), 'consomme' => $l->consomme->enTexte(), 'resteAFaire' => $texte($l->resteAFaire), 'atterrissage' => $texte($l->atterrissage), 'derive' => $l->derive,
            'margeFinale' => $texte($l->margeFinale), 'margeVendue' => $texte($l->margeVendue), 'prochainJalon' => $l->prochainJalon?->format('Y-m-d'),
        ];
    }
}
