<?php

declare(strict_types=1);

// Story: US-010, US-061

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\Staffing\CelluleStaffing;
use App\Projet\Application\Staffing\ConfrontationStaffing;
use App\Projet\Application\Staffing\PersonneStaffing;
use App\Projet\Application\Staffing\ProfilStaffing;
use App\Projet\Application\Staffing\SemaineStaffing;
use App\Projet\Application\Staffing\Staffing;

/**
 * Staffing prévu d'un projet sur 8 semaines (1 à 12 avec `semaines`) : jours fermes et provisoires par personne, par profil et par semaine,
 * absences en jours seulement (jamais de motif). Mêmes handlers et mêmes droits (ProjetVoter) que le bloc Staffing de la fiche projet.
 * Les jours sont des décimaux en texte (« 5.50 ») ; une semaine se désigne par son lundi.
 * `ecartResteAFaire` confronte les jours affectés (26 semaines, fermes puis avec le provisoire) au reste à faire courant : absent quand le reste à faire n'est pas saisi.
 * `confrontationParProfil` (ADR-014, US-063) porte la même confrontation profil par profil que l'écran : `profils[]` (reste à faire, ferme, provisoire, écarts, date de fin), `nonVentile` et `total` ;
 * un profil sans reste à faire saisi a `resteAFaire` nul et aucun écart, et n'entre pas dans le total.
 * `dateFinResultante` (lundi de la semaine où le cumul atteint le reste à faire) est absente quand le staffing ne le couvre pas : jamais de date extrapolée.
 */
#[ApiResource(
    uriTemplate: '/projets/{id}/staffing',
    shortName: 'StaffingProjet',
    operations: [new Get(
        provider: StaffingProvider::class,
        openapi: new Operation(
            summary: 'Staffing prévu d\'un projet par semaine, par personne et par profil',
            parameters: [new Parameter('semaines', 'query', 'Nombre de semaines à partir du lundi de la semaine courante, de 1 à 12 (8 par défaut).', false, schema: ['type' => 'integer', 'minimum' => 1, 'maximum' => 12, 'default' => 8])],
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                '404' => new Response('Projet inconnu : problème RFC 9457.'),
                '422' => new Response('Nombre de semaines hors de 1 à 12 ou non numérique : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class StaffingApi
{
    /**
     * @param list<array{debut: string, numero: int, ferme: string, provisoire: string, aucuneAffectation: bool}>                                $semaines
     * @param list<array{nom: string, profil: ?string, semaines: list<array{ferme: string, provisoire: string, absence: string}>, totalAffecte: string}> $personnes
     * @param list<array{profil: string, semaines: list<array{ferme: string, provisoire: string}>, total: string}>                                $profils
     * @param ?array{profils: list<array<string, mixed>>, nonVentile?: string, total?: array<string, mixed>}                                                                     $confrontationParProfil
     * @param ?array{resteAFaire: string, affecteFerme: string, affecteProvisoire: string, ecartFerme: string, ecartAvecProvisoire: string, couvert: bool, manque?: string, finContractuelle?: string, ecartSemainesFinContractuelle?: int} $ecartResteAFaire écarts en jours (positif : non couvert)
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $debut,
        public string $fin,
        public array $semaines,
        public array $personnes,
        public array $profils,
        public ?array $ecartResteAFaire = null,
        public ?string $dateFinResultante = null,
        public ?array $confrontationParProfil = null,
    ) {}

    public static function depuis(string $projetId, Staffing $staffing, ?ConfrontationStaffing $confrontation = null): self
    {
        return new self(
            $projetId,
            $staffing->debut->format('Y-m-d'),
            $staffing->fin->format('Y-m-d'),
            array_map(static fn(SemaineStaffing $s): array => [
                'debut' => $s->debut->format('Y-m-d'),
                'numero' => $s->numero,
                'ferme' => $s->ferme,
                'provisoire' => $s->provisoire,
                'aucuneAffectation' => $s->aucuneAffectation(),
            ], $staffing->semaines),
            array_map(static fn(PersonneStaffing $p): array => [
                'nom' => $p->nom,
                'profil' => $p->profil,
                'semaines' => array_map(static fn(CelluleStaffing $c): array => ['ferme' => $c->ferme, 'provisoire' => $c->provisoire, 'absence' => $c->absence], $p->cellules),
                'totalAffecte' => $p->totalAffecte,
            ], $staffing->personnes),
            array_map(static fn(ProfilStaffing $p): array => [
                'profil' => $p->profil,
                'semaines' => array_map(static fn(CelluleStaffing $c): array => ['ferme' => $c->ferme, 'provisoire' => $c->provisoire], $p->cellules),
                'total' => $p->total,
            ], $staffing->profils),
            null === $confrontation ? null : self::ecart($confrontation),
            $confrontation?->fin?->semaine?->format('Y-m-d'),
            null === $confrontation ? null : ConfrontationParProfilApi::depuis($confrontation->parProfil),
        );
    }

    /** @return ?array{resteAFaire: string, affecteFerme: string, affecteProvisoire: string, ecartFerme: string, ecartAvecProvisoire: string, couvert: bool, manque?: string, finContractuelle?: string, ecartSemainesFinContractuelle?: int} */
    private static function ecart(ConfrontationStaffing $c): ?array
    {
        if (null === $c->ecart) {
            return null;
        }
        $manque = $c->fin?->manqueTexte();

        return array_filter([
            'resteAFaire' => $c->ecart->resteAFaireTexte(),
            'affecteFerme' => $c->ecart->affecteFermeTexte(),
            'affecteProvisoire' => $c->ecart->affecteProvisoireTexte(),
            'ecartFerme' => $c->ecart->ecartFermeTexte(),
            'ecartAvecProvisoire' => $c->ecart->ecartAvecProvisoireTexte(),
            'couvert' => $c->ecart->estCouvert(),
            'manque' => $manque,
            'finContractuelle' => $c->finContractuelle?->format('Y-m-d'),
            'ecartSemainesFinContractuelle' => $c->ecartSemaines,
        ], static fn(mixed $valeur): bool => null !== $valeur);
    }
}
