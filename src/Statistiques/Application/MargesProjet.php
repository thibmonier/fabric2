<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Application;

use App\Shared\Application\MasquageCouts;
use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\CoutConsomme;
use App\Statistiques\Domain\CoutResteAFaire;
use App\Statistiques\Domain\EcartMarge;
use App\Statistiques\Domain\MargeATerminaison;
use App\Statistiques\Domain\MargeVendue;
use App\Statistiques\Domain\Quantite;

/**
 * Marges d'un projet, après masquage : un coût qui révélerait celui d'une personne (moins de N personnes dans le consommé) sort d'ici vide, avec sa raison.
 * La marge vendue ne dépend d'aucun coût individuel (montant et coût prévu du projet) : elle n'est jamais masquée.
 */
final readonly class MargesProjet
{
    private const array TERMES_A_TERMINAISON = ['montant_contrat', 'cout_consomme', 'cout_reste_a_faire', 'achats'];

    public function __construct(
        public IndicateurCalcule $vendue,
        public IndicateurCalcule $aTerminaison,
        public EcartMargeIndicateur $ecart,
    ) {}

    public static function calculer(ContratProjet $contrat, CoutConsomme $cout, Quantite $joursConsommes, ?Quantite $resteAFaire, MasquageCouts $masquage, Quantite $seuilEcart): self
    {
        $montant = null === $contrat->montantContrat ? null : Quantite::depuis($contrat->montantContrat);
        $vendue = MargeVendue::pourcentage($montant, $contrat->coutPrevu);
        $vendueCalculee = new IndicateurCalcule(
            MargeVendue::FORMULE,
            ['montant_contrat' => $montant?->enTexte(), 'cout_prevu' => $contrat->coutPrevu?->enTexte()],
            $vendue?->enTexte(),
        );
        $raison = $masquage->raison($cout->personnes);
        if (null !== $raison) {
            return new self($vendueCalculee, self::masquee($raison), new EcartMargeIndicateur(null, 'masque', $raison));
        }

        $coutRaf = CoutResteAFaire::valoriser($resteAFaire, $cout->euros, $joursConsommes);
        $achats = $contrat->achats ?? Quantite::zero();
        $terminaison = MargeATerminaison::pourcentage($montant, $cout->euros, $coutRaf, $achats);
        $termes = array_combine(self::TERMES_A_TERMINAISON, [$montant?->enTexte(), $cout->euros?->enTexte(), $coutRaf?->enTexte(), $achats->enTexte()]);

        return new self(
            $vendueCalculee,
            new IndicateurCalcule(MargeATerminaison::FORMULE, $termes, $terminaison?->enTexte(), null, MargeATerminaison::montant($montant, $cout->euros, $coutRaf, $achats)?->enTexte()),
            self::ecart(EcartMarge::entre($vendue, $terminaison, $seuilEcart)),
        );
    }

    private static function masquee(string $raison): IndicateurCalcule
    {
        return new IndicateurCalcule(MargeATerminaison::FORMULE, array_fill_keys(self::TERMES_A_TERMINAISON, null), null, $raison);
    }

    private static function ecart(?EcartMarge $ecart): EcartMargeIndicateur
    {
        if (null === $ecart) {
            return new EcartMargeIndicateur(null, 'non_calculable', 'Écart non calculable : une des deux marges n\'est pas calculable.');
        }

        return new EcartMargeIndicateur($ecart->points->enTexte(), $ecart->statut->value, $ecart->statut->libelle());
    }
}
