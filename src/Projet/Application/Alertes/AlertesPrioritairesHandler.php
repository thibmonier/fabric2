<?php

declare(strict_types=1);

// Story: US-017, US-054

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\AlerteVue;
use App\Projet\Domain\FiltreAlertes;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\Horloge;

/** Les cinq alertes les plus sérieuses du périmètre de la personne connectée (le droit PROJETS_LISTER est exigé par l'appelant). */
final readonly class AlertesPrioritairesHandler
{
    public const int LIMITE = 5;

    public function __construct(private AlerteRepository $alertes, private PerimetreCourant $perimetre, private Horloge $horloge) {}

    public function __invoke(): AlertesPrioritaires
    {
        $perimetre = $this->perimetre->obtenir();
        $maintenant = $this->horloge->maintenant();
        // Le directeur voit tout, reportées comprises ; le chef de projet ne voit pas ses alertes reportées (ADR-013).
        $filtre = new FiltreAlertes(avecReportees: $perimetre->estTous());

        return new AlertesPrioritaires(
            $this->alertes->compterOuvertes($perimetre, $filtre, $maintenant),
            array_map(static fn(AlerteVue $a): AlerteExpliquee => AlerteExpliquee::depuis($a, $maintenant), $this->alertes->ouvertes($perimetre, $filtre, $maintenant, self::LIMITE, 0)),
        );
    }
}
