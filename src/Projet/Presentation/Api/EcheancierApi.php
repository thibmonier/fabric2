<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\Echeancier\AlerteEcheance;
use App\Projet\Application\Echeancier\Echeancier;
use App\Projet\Application\Echeancier\LigneEcheancier;

/**
 * Échéancier de facturation d'un projet (date, montant, statut, retard) et alerte « échéance non facturée » la plus grave :
 * à surveiller à 5 jours de retard, critique à 15. Mêmes handlers et mêmes droits (ProjetVoter) que le bloc de la fiche projet.
 * Les montants sont décimaux en texte ; masqués (`null`, avec `raisonMasquage`) quand la marge du projet l'est (US-008).
 */
#[ApiResource(
    uriTemplate: '/projets/{id}/echeances',
    shortName: 'Echeancier',
    operations: [new Get(
        provider: EcheancierProvider::class,
        openapi: new Operation(
            summary: 'Échéancier de facturation d\'un projet : échéances triées par date prévue, alerte la plus grave et totaux',
            responses: [
                '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                '403' => new Response('Projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                '404' => new Response('Projet inconnu : problème RFC 9457.'),
            ],
        ),
    )],
)]
final readonly class EcheancierApi
{
    /**
     * @param list<array{id: string, libelle: string, datePrevue: string, montant: ?string, statut: string, statutLibelle: string, dateFacturation: ?string, retardJours: int, niveau: ?string}> $echeances
     * @param ?array{niveau: string, echeanceId: string, libelle: string, datePrevue: string, montant: ?string, retardJours: int, seuilJours: int, message: string} $alerte
     * @param array{montantTotal: ?string, montantFacture: ?string, montantEncaisse: ?string} $totaux
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public array $echeances,
        public ?array $alerte,
        public array $totaux,
        public ?string $raisonMasquage,
    ) {}

    public static function depuis(string $projetId, Echeancier $echeancier): self
    {
        return new self(
            $projetId,
            array_map(self::ligne(...), $echeancier->lignes),
            null === $echeancier->alerte ? null : self::alerte($echeancier->alerte),
            ['montantTotal' => $echeancier->montantTotal, 'montantFacture' => $echeancier->montantFacture, 'montantEncaisse' => $echeancier->montantEncaisse],
            $echeancier->raisonMasquage,
        );
    }

    /** @return array{id: string, libelle: string, datePrevue: string, montant: ?string, statut: string, statutLibelle: string, dateFacturation: ?string, retardJours: int, niveau: ?string} */
    private static function ligne(LigneEcheancier $ligne): array
    {
        return [
            'id' => $ligne->id,
            'libelle' => $ligne->libelle,
            'datePrevue' => $ligne->datePrevue->format('Y-m-d'),
            'montant' => $ligne->montant,
            'statut' => $ligne->statut->value,
            'statutLibelle' => $ligne->statut->libelle(),
            'dateFacturation' => $ligne->dateFacturation?->format('Y-m-d'),
            'retardJours' => $ligne->retardJours,
            'niveau' => $ligne->niveau?->value,
        ];
    }

    /** @return array{niveau: string, echeanceId: string, libelle: string, datePrevue: string, montant: ?string, retardJours: int, seuilJours: int, message: string} */
    private static function alerte(AlerteEcheance $alerte): array
    {
        return [
            'niveau' => $alerte->niveau->value,
            'echeanceId' => $alerte->echeanceId,
            'libelle' => $alerte->libelleEcheance,
            'datePrevue' => $alerte->datePrevue->format('Y-m-d'),
            'montant' => $alerte->montant,
            'retardJours' => $alerte->retardJours,
            'seuilJours' => $alerte->seuilJours,
            'message' => $alerte->message(),
        ];
    }
}
