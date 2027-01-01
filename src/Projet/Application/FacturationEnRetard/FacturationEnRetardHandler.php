<?php

declare(strict_types=1);

// Story: US-039, US-059

namespace App\Projet\Application\FacturationEnRetard;

use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\SeuilsRepository;
use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\FinanceLecture;

/**
 * Ce qui reste à facturer au-delà de la date prévue, pour l'accueil du directeur : le chiffre est celui du dashboard Finance (même lecture, filtre par défaut),
 * ADR-012 « une seule source par chiffre ». Le niveau vient des seuils d'échéance (orange puis rouge), comme l'alerte qu'il annonce.
 */
final readonly class FacturationEnRetardHandler
{
    public function __construct(private FinanceLecture $finance, private SeuilsRepository $seuils, private Horloge $horloge) {}

    public function __invoke(): FacturationEnRetard
    {
        $jour = new \DateTimeImmutable($this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $retard = $this->finance->retard(FiltresFinance::depuis(null, null, null), $jour);
        if (0 === $retard->echeances || null === $retard->projetId) {
            return new FacturationEnRetard(0, null, null);
        }
        $niveau = $retard->jours >= $this->seuils->echeanceNonFacturee()->rougeJours ? NiveauAlerte::Rouge : NiveauAlerte::Orange;

        return new FacturationEnRetard($retard->echeances, $retard->montant?->enTexte(), new PlusAncienneEcheance($retard->projetId, (string) $retard->projet, (string) $retard->libelle, $retard->jours, $niveau));
    }
}
