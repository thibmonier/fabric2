<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Application\Risques;

use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueInconnu;
use App\Projet\Domain\RisqueRepository;

/** Un risque d'un autre projet est traité comme inconnu (pas d'IDOR). Le droit PROJET_GERER_RISQUES est exigé par l'appelant. */
final readonly class ModifierRisqueHandler
{
    public function __construct(private RisqueRepository $risques) {}

    /**
     * @throws RisqueInconnu
     * @throws ChampsInvalides
     */
    public function __invoke(ModifierRisque $commande): Risque
    {
        $risque = $this->risques->parId($commande->risqueId);
        if (null === $risque || $risque->projetId !== $commande->projetId) {
            throw RisqueInconnu::pourId($commande->risqueId);
        }
        $modifie = $risque->modifier($commande->libelle, $commande->gravite, $commande->action, $commande->responsable, $commande->echeance);
        $this->risques->mettreAJour($modifie);

        return $modifie;
    }
}
