<?php

declare(strict_types=1);

// Story: US-017, US-054

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\FiltreAlertes;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\Horloge;

/** Alertes ouvertes (filtrées) et closes du périmètre. Le droit PROJETS_LISTER est exigé par l'appelant. */
final readonly class ListerAlertesHandler
{
    /** shortcut: pas de pagination (une centaine d'alertes ouvertes au plus pour douze projets), à paginer au-delà de 100 lignes. */
    private const int MAXIMUM = 100;
    private const int CLOSES = 20;

    public function __construct(private AlerteRepository $alertes, private PerimetreCourant $perimetre, private Horloge $horloge) {}

    public function __invoke(FiltreAlertes $filtre = new FiltreAlertes()): ListeAlertes
    {
        $perimetre = $this->perimetre->obtenir();
        $maintenant = $this->horloge->maintenant();
        // Le directeur voit tout, reportées comprises ; pour le chef de projet elles ont leur onglet (ADR-013).
        $tout = $perimetre->estTous();
        $filtre = new FiltreAlertes($filtre->niveau, $filtre->ancienneteMinJours, $filtre->projetId, $tout);

        return new ListeAlertes(
            $this->expliquer($maintenant, $this->alertes->ouvertes($perimetre, $filtre, $maintenant, self::MAXIMUM, 0)),
            $this->alertes->compterOuvertes($perimetre, new FiltreAlertes(avecReportees: $tout), $maintenant),
            $this->expliquer($maintenant, $this->alertes->closes($perimetre, self::CLOSES)),
            $tout ? [] : $this->expliquer($maintenant, $this->alertes->reportees($perimetre, $maintenant)),
        );
    }

    /**
     * @param list<AlerteVue> $vues
     *
     * @return list<AlerteExpliquee>
     */
    private function expliquer(\DateTimeImmutable $maintenant, array $vues): array
    {
        return array_map(static fn(AlerteVue $a): AlerteExpliquee => AlerteExpliquee::depuis($a, $maintenant), $vues);
    }
}
