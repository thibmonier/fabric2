<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteInconnue;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ReportAlerte;
use App\Shared\Domain\Horloge;

/** Reporte une alerte de 1 à 30 jours (ADR-013) ; remplace un report précédent. Le droit ALERTE_TRAITER est exigé par l'appelant. */
final readonly class ReporterAlerteHandler
{
    private AlerteOuverte $ouverte;

    public function __construct(private AlerteRepository $alertes, private Horloge $horloge)
    {
        $this->ouverte = new AlerteOuverte($alertes);
    }

    /**
     * @throws AlerteInconnue
     * @throws ChampsInvalides
     */
    public function __invoke(ReporterAlerte $commande): AlerteVue
    {
        $alerte = $this->ouverte->trouver($commande->alerteId);
        $this->alertes->reporter($alerte->id, ReportAlerte::pour($this->date($commande->jusquAu), $alerte->niveau, $this->horloge->maintenant()));

        return $this->ouverte->trouver($alerte->id);
    }

    private function date(?string $saisie): \DateTimeImmutable
    {
        if (null === $saisie || '' === trim($saisie)) {
            throw new ChampsInvalides(['jusquAu' => 'la date de report est obligatoire.']);
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $saisie);
        if (false === $date || $date->format('Y-m-d') !== $saisie) {
            throw new ChampsInvalides(['jusquAu' => 'la date doit être au format AAAA-MM-JJ.']);
        }

        return $date;
    }
}
