<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Tout ce que lit l'écran Finance : un mois par élément de la période, les projets sous contrat, le retard de facturation et le nombre de personnes derrière les coûts (base du masquage). */
final readonly class DonneesFinance
{
    /**
     * @param list<MoisFinance>  $mois
     * @param list<ProjetFinance> $projets
     * @param list<MontantClient> $poids le montant des contrats actifs de chaque client (non classé : PoidsClients s'en charge)
     */
    public function __construct(public array $mois, public array $projets, public RetardFacturation $retard, public int $personnes, public FacturesAEmettre $aEmettre = new FacturesAEmettre([], 0, null), public array $poids = []) {}
}
