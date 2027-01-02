<?php

declare(strict_types=1);

// Story: US-017, US-018, US-055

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
            summary: 'Accueil : nombre de projets, alertes prioritaires du périmètre et, selon le profil, décisions à prendre (directeur) ou actions de la semaine (chef de projet)',
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Profil sans accueil de projets (administrateur : son accueil est un écran à part) : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class AccueilApi
{
    /**
     * @param array{total: int, alertes: list<AlerteApi>} $alertes
     * @param ?DecisionsApi                                $decisions bloc réservé au directeur (droit DECISIONS_VOIR) : nul pour le chef de projet
     * @param ?MargePerdueApi                              $margePerdue marge perdue à terminaison des projets critiques : directeur seul (droit de voir les coûts)
     * @param list<array{type: string, typeLibelle: string, date: string, projetId: string, projetNom: string, libelle: string}> $prochainesEcheances cinq au plus sur 30 jours, la plus proche d'abord ; le directeur n'a que jalons et facturations
     * @param ?array{termineLe: string, id?: string, demarreLe?: string, projetsEvalues?: int, echecs?: int, resultat?: string} $dernierControle dernier contrôle des alertes ; nul si aucun n'a jamais eu lieu ; le détail (projets évalués, échecs) seulement pour le directeur et l'administrateur
     * @param ?SuiviSemaineApi                             $suivi     facturé sur contrat et temps saisis du chef de projet : nul pour le directeur
     * @param ?ActionsSemaineApi                           $aFaire    « À faire cette semaine » du chef de projet : nul pour le directeur
     */
    public function __construct(public int $projets, public array $alertes, public ?DecisionsApi $decisions = null, public ?ActionsSemaineApi $aFaire = null, public ?SuiviSemaineApi $suivi = null, public ?MargePerdueApi $margePerdue = null, public array $prochainesEcheances = [], public ?array $dernierControle = null) {}
}
