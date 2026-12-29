<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Application\Echeancier;

use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\Echeance;
use App\Projet\Domain\EcheanceRepository;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\SeuilsRepository;
use App\Shared\Domain\Horloge;

/**
 * Recalcule les alertes « échéance non facturée » d'un projet : ouvre, fait évoluer ou clôt, une seule alerte ouverte par échéance.
 * Idempotent : le rejouer ne change rien. L'heure vient de l'Horloge.
 */
final readonly class RecalculerEcheancesHandler
{
    public function __construct(
        private EcheanceRepository $echeances,
        private AlerteRepository $alertes,
        private SeuilsRepository $seuils,
        private Horloge $horloge,
    ) {}

    public function __invoke(string $projetId): void
    {
        $regle = new RegleEcheanceNonFacturee($this->seuils->echeanceNonFacturee());
        $maintenant = $this->horloge->maintenant();
        $ouvertes = [];
        foreach ($this->alertes->ouvertesDuProjet($projetId) as $alerte) {
            $ouvertes[$alerte->echeanceId] = $alerte;
        }

        foreach ($this->echeances->parProjet($projetId) as $echeance) {
            $this->synchroniser($echeance, $regle->niveau($echeance, $maintenant), $ouvertes[$echeance->id] ?? null, $maintenant);
        }
    }

    private function synchroniser(Echeance $echeance, ?NiveauAlerte $niveau, ?Alerte $existante, \DateTimeImmutable $maintenant): void
    {
        if (null === $niveau) {
            if (null !== $existante) {
                $this->alertes->clore($existante->id, $maintenant);
            }

            return;
        }
        if (null === $existante) {
            $this->alertes->ouvrir(new Alerte($this->alertes->identifiantSuivant(), $echeance->projetId, $echeance->id, RegleEcheanceNonFacturee::CODE, $niveau, $maintenant));

            return;
        }
        if ($niveau !== $existante->niveau) {
            $this->alertes->changerNiveau($existante->id, $niveau);
        }
    }
}
