<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\SuiviSemaine;

use App\Projet\Application\Echeancier\Cents;
use App\Projet\Domain\Centiemes;
use App\Projet\Domain\EcheanceRepository;

/**
 * « Facturé sur contrat » : échéances facturées ou encaissées sur le montant des contrats, des projets donnés (le droit de les voir est exigé par l'appelant).
 * Seuls comptent les projets dont le montant de contrat est connu ; sans aucune échéance saisie, rien n'est calculé (jamais 0 %).
 *
 * shortcut: une lecture d'échéances par projet (une douzaine par chef de projet), à grouper si le portefeuille grossit.
 */
final readonly class FactureSurContratHandler
{
    public function __construct(private EcheanceRepository $echeances) {}

    /** @param array<string, ?string> $contratParProjet montant du contrat (euros, texte) par identifiant de projet, nul s'il est inconnu */
    public function __invoke(array $contratParProjet): FactureSurContrat
    {
        $facturees = [];
        $contrats = [];
        $saisies = 0;
        foreach ($contratParProjet as $projetId => $contrat) {
            if (null === $contrat) {
                continue;
            }
            $contrats[] = $contrat;
            foreach ($this->echeances->parProjet((string) $projetId) as $echeance) {
                ++$saisies;
                $echeance->statut->estFacture() && $facturees[] = $echeance->montant;
            }
        }
        if (0 === $saisies || [] === $contrats) {
            return new FactureSurContrat(null, null, null);
        }
        $facture = Cents::somme($facturees);
        $total = Cents::somme($contrats);
        $totalCentimes = Centiemes::depuis($total);

        return new FactureSurContrat($facture, $total, 0 === $totalCentimes ? null : intdiv(Centiemes::depuis($facture) * 100 + intdiv($totalCentimes, 2), $totalCentimes));
    }
}
