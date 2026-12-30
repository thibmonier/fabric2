<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Application\MargePerdue;

use App\Projet\Application\ListerProjets\ProjetListe;
use App\Projet\Domain\Centiemes;
use App\Projet\Domain\StatutCalcule;

/**
 * « Marge perdue à terminaison » : pour chaque projet critique (santé rouge), (marge vendue − marge à terminaison) × montant du contrat, cumulée.
 * Les marges lues sont celles de la liste, déjà masquées (US-008) : un projet à marge masquée ou sans marge calculable est exclu et compté, jamais chiffré.
 * Une marge à terminaison supérieure à la vendue ne compte pas comme un gain : la perte d'un projet est au plus nulle.
 */
final readonly class MargePerdueHandler
{
    /** @param list<ProjetListe> $lignes */
    public function __invoke(array $lignes): MargePerdue
    {
        $total = 0;
        $projets = 0;
        $exclus = 0;
        foreach ($lignes as $ligne) {
            if (StatutCalcule::Rouge !== $ligne->sante) {
                continue;
            }
            $perte = $this->perteEnCentimes($ligne);
            if (null === $perte) {
                ++$exclus;
                continue;
            }
            $total += $perte;
            ++$projets;
        }

        return new MargePerdue(0 === $projets ? null : Centiemes::texte($total), $projets, $exclus);
    }

    private function perteEnCentimes(ProjetListe $ligne): ?int
    {
        $vendue = $ligne->indicateurs->margeVendue->valeur;
        $terminaison = $ligne->indicateurs->margeATerminaison->valeur;
        $montant = $ligne->indicateurs->venduEuros;
        if (null === $vendue || null === $terminaison || null === $montant || null !== $ligne->indicateurs->margeATerminaison->raisonMasquage) {
            return null;
        }
        $ecartPoints = max(0, Centiemes::depuis($vendue) - Centiemes::depuis($terminaison));

        // centièmes de point × centimes ÷ 10 000 : l'arrondi se fait au centime.
        return intdiv($ecartPoints * Centiemes::depuis($montant) + 5000, 10000);
    }
}
