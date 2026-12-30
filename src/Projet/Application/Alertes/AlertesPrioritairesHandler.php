<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\Alertes;

use App\Projet\Domain\AlerteRepository;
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
        $filtre = new FiltreAlertes();

        return new AlertesPrioritaires(
            $this->alertes->compterOuvertes($perimetre, $filtre, $maintenant),
            array_map(AlerteExpliquee::depuis(...), $this->alertes->ouvertes($perimetre, $filtre, $maintenant, self::LIMITE, 0)),
        );
    }
}
