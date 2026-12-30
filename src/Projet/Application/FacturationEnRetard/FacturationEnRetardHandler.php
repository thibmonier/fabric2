<?php

declare(strict_types=1);

// Story: US-039

namespace App\Projet\Application\FacturationEnRetard;

use App\Projet\Application\Echeancier\Cents;
use App\Projet\Domain\EcheanceEnRetard;
use App\Projet\Domain\EcheanceRepository;
use App\Shared\Domain\Horloge;

/**
 * Ce qui reste à facturer au-delà de la date prévue, pour l'accueil du directeur : seul son accueil l'appelle.
 * Le retard se calcule comme à l'échéancier (Echeance::retardJours), l'heure vient de l'Horloge ; le niveau est celui de l'alerte ouverte.
 */
final readonly class FacturationEnRetardHandler
{
    public function __construct(private EcheanceRepository $echeances, private Horloge $horloge) {}

    public function __invoke(): FacturationEnRetard
    {
        $maintenant = $this->horloge->maintenant();
        $retards = $this->echeances->enRetardAvecAlerte();
        if ([] === $retards) {
            return new FacturationEnRetard(0, null, null);
        }

        $plusAncienne = array_reduce(
            $retards,
            static fn(?EcheanceEnRetard $retenue, EcheanceEnRetard $e): EcheanceEnRetard => null === $retenue || $e->echeance->retardJours($maintenant) > $retenue->echeance->retardJours($maintenant) ? $e : $retenue,
        );

        return new FacturationEnRetard(
            \count($retards),
            Cents::somme(array_map(static fn(EcheanceEnRetard $e): string => $e->echeance->montant, $retards)),
            new PlusAncienneEcheance($plusAncienne->echeance->projetId, $plusAncienne->projetNom, $plusAncienne->echeance->libelle, $plusAncienne->echeance->retardJours($maintenant), $plusAncienne->niveau),
        );
    }
}
