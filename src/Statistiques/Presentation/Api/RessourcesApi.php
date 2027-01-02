<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\Response;
use App\Statistiques\Application\ConsulterRessources\CelluleOccupation;
use App\Statistiques\Application\ConsulterRessources\LigneProfil;
use App\Statistiques\Application\ConsulterRessources\PersonneATraiter;
use App\Statistiques\Application\ConsulterRessources\Ressources;
use App\Statistiques\Application\ConsulterRessources\SemaineRessources;

/**
 * Ressources des prochaines semaines : par semaine la capacité (congés déduits) et la charge ferme et provisoire en jours, les tuiles
 * (intercontrat, TACE, congés, besoins non couverts), les personnes libres, sous-chargées ou au-dessus de 100 % avec leur taux par semaine
 * (jamais de motif d'absence : un congé est un statut), et les jours libres contre les besoins par profil.
 * Mêmes handler et droit (BuVoter, directeur et administrateur) que l'écran « Staffing et ressources ». Une semaine se désigne par son lundi ;
 * une valeur absente est null, jamais zéro.
 */
#[ApiResource(
    uriTemplate: '/bu/staffing',
    shortName: 'StaffingBu',
    operations: [new Get(
        provider: RessourcesProvider::class,
        openapi: new Operation(
            summary: 'Ressources du staffing : charge contre capacité, personnes à traiter, jours libres et besoins par profil',
            parameters: [
                new Parameter('horizon', 'query', 'Horizon à partir du lundi suivant : 12s (12 semaines, défaut), 4s, 6m (26 semaines) ou 12m (52 semaines).', false, schema: ['type' => 'string', 'enum' => ['12s', '4s', '6m', '12m'], 'default' => '12s']),
                new Parameter('profil', 'query', 'Code d\'un profil connu : restreint les chiffres, le graphique et les tableaux à ce profil.', false, schema: ['type' => 'string']),
                new Parameter('client', 'query', 'Identifiant d\'un client : ne garde que les affectations et les besoins de ses projets.', false, schema: ['type' => 'string', 'format' => 'uuid']),
                new Parameter('type', 'query', 'Type de projet : forfait ou regie.', false, schema: ['type' => 'string', 'enum' => ['forfait', 'regie']]),
            ],
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Réservé au directeur et à l\'administrateur : problème RFC 9457.'),
                '422' => new Response('Horizon, profil, client ou type hors de leur liste : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class RessourcesApi
{
    /**
     * @param list<string>                                                                                                              $profils
     * @param array{sousCharge: string, surcharge: string}                                                                              $seuils
     * @param array{moyenne: ?string, niveau: ?string}                                                                                  $intercontrat
     * @param array{valeur: ?string, cible: ?string}                                                                                    $tace
     * @param array{min: int, max: int}                                                                                                 $conges
     * @param array{declare: bool, jours: string, projets: int}                                                                         $besoinsNonCouverts
     * @param list<array{debut: string, numero: int, capacite: string, ferme: string, provisoire: string, ecart: string, ecartPersonnes: int}> $semaines
     * @param list<array{id: string, nom: string, profil: ?string, semaines: list<array{debut: string, statut: string, taux: ?string}>}>   $personnesATraiter
     * @param list<array{profil: string, effectif: int, joursLibres: string, besoin: string, ecart: string}>                            $profilsResume
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $horizon,
        public ?string $profil,
        public ?string $client,
        public ?string $type,
        public string $debut,
        public string $fin,
        public array $profils,
        public bool $staffingConnu,
        public array $seuils,
        public array $intercontrat,
        public array $tace,
        public array $conges,
        public array $besoinsNonCouverts,
        public array $semaines,
        public array $personnesATraiter,
        public array $profilsResume,
    ) {}

    public static function depuis(Ressources $r): self
    {
        $premiere = $r->semaines[0]->debut;
        $derniere = $r->semaines[\count($r->semaines) - 1]->debut;
        $moyenne = $r->activite->moyenne();

        return new self(
            'staffing',
            $r->horizon->value,
            $r->profil,
            $r->filtre?->client,
            $r->filtre?->type,
            $premiere->format('Y-m-d'),
            $derniere->format('Y-m-d'),
            $r->profils,
            $r->staffingConnu,
            ['sousCharge' => $r->seuils->sousCharge->enTexte(), 'surcharge' => $r->seuils->surcharge->enTexte()],
            ['moyenne' => $moyenne?->pourcentage->enTexte(), 'niveau' => $moyenne?->niveau($r->activite->seuils)->value],
            ['valeur' => $r->tace?->valeur?->enTexte(), 'cible' => $r->tace?->cibleMin?->enTexte()],
            ['min' => $r->activite->congesMinimum(), 'max' => $r->activite->congesMaximum()],
            ['declare' => $r->besoins->declare, 'jours' => $r->besoins->jours->enTexte(), 'projets' => $r->besoins->projets],
            array_map(static fn(SemaineRessources $s): array => [
                'debut' => $s->debut->format('Y-m-d'),
                'numero' => $s->numero,
                'capacite' => $s->capacite->enTexte(),
                'ferme' => $s->ferme->enTexte(),
                'provisoire' => $s->provisoire->enTexte(),
                'ecart' => $s->ecart()->enTexte(),
                'ecartPersonnes' => $s->ecartEnPersonnes(),
            ], $r->semaines),
            array_map(static fn(PersonneATraiter $p): array => [
                'id' => $p->id,
                'nom' => $p->nom,
                'profil' => $p->profil,
                'semaines' => array_map(static fn(CelluleOccupation $c): array => ['debut' => $c->semaine->format('Y-m-d'), 'statut' => $c->statut->value, 'taux' => $c->taux?->enTexte()], $p->cellules),
            ], $r->personnes),
            array_map(static fn(LigneProfil $l): array => [
                'profil' => $l->profil,
                'effectif' => $l->effectif,
                'joursLibres' => $l->joursLibres->enTexte(),
                'besoin' => $l->besoin->enTexte(),
                'ecart' => $l->ecart()->enTexte(),
            ], $r->parProfil),
        );
    }
}
