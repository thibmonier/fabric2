<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Infrastructure\Fixtures\GabaritDates;
use App\Shared\Domain\Horloge;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Jeu fictif de `fixtures/float/affectations.json`, au format de l'API Float : aucune requête réseau. `F999` n'existe pas dans le jeu fictif : il illustre l'anomalie `identifiant_inconnu`. */
final readonly class AffectationsFloatSimulees implements AffectationsFloat
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/fixtures/float/affectations.json')]
        private string $fichier,
        private Horloge $horloge,
    ) {}

    public function allocations(): iterable
    {
        $contenu = file_get_contents($this->fichier);
        if (false === $contenu) {
            throw new \RuntimeException('Jeu fictif Float illisible : ' . $this->fichier);
        }

        // Dates relatives à la semaine courante (jetons {S0}, {S+1}…) : la démonstration reste vraie quel que soit le jour.
        yield from AllocationsFloatJson::lire(GabaritDates::resoudre($contenu, $this->horloge->maintenant()));
    }
}
