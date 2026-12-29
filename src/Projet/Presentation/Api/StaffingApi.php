<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\Staffing\CelluleStaffing;
use App\Projet\Application\Staffing\PersonneStaffing;
use App\Projet\Application\Staffing\ProfilStaffing;
use App\Projet\Application\Staffing\SemaineStaffing;
use App\Projet\Application\Staffing\Staffing;

/**
 * Staffing prévu d'un projet sur 8 semaines (1 à 12 avec `semaines`) : jours fermes et provisoires par personne, par profil et par semaine,
 * absences en jours seulement (jamais de motif). Mêmes handlers et mêmes droits (ProjetVoter) que le bloc Staffing de la fiche projet.
 * Les jours sont des décimaux en texte (« 5.50 ») ; une semaine se désigne par son lundi.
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
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $debut,
        public string $fin,
        public array $semaines,
        public array $personnes,
        public array $profils,
    ) {}

    public static function depuis(string $projetId, Staffing $staffing): self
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
        );
    }
}
