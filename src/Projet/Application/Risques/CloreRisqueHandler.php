<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Application\Risques;

use App\Projet\Domain\RisqueInconnu;
use App\Projet\Domain\RisqueRepository;
use App\Shared\Domain\Horloge;

/** Un risque d'un autre projet est traité comme inconnu (pas d'IDOR). Le droit PROJET_GERER_RISQUES est exigé par l'appelant. */
final readonly class CloreRisqueHandler
{
    public function __construct(private RisqueRepository $risques, private Horloge $horloge) {}

    /** @throws RisqueInconnu */
    public function __invoke(CloreRisque $commande): void
    {
        $risque = $this->risques->parId($commande->risqueId);
        if (null === $risque || $risque->projetId !== $commande->projetId) {
            throw RisqueInconnu::pourId($commande->risqueId);
        }
        $this->risques->mettreAJour($risque->clore($this->horloge->maintenant()));
    }
}
