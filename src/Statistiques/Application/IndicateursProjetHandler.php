<?php

declare(strict_types=1);

// Story: US-006, US-008

namespace App\Statistiques\Application;

use App\Shared\Application\MasquageCouts;
use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\Atterrissage;
use App\Statistiques\Domain\Avancement;
use App\Statistiques\Domain\ContratProjets;
use App\Statistiques\Domain\CoutsConsommes;
use App\Statistiques\Domain\Derive;
use App\Statistiques\Domain\ProjetIntrouvable;
use App\Statistiques\Domain\Quantite;

/**
 * Requête unique de l'écran et de l'API : aucun calcul d'indicateur ailleurs que dans les formules du Domain.
 * Le droit PROJET_VOIR est exigé par l'appelant (voter) avant l'appel. Le masquage des coûts individuels (US-008) est appliqué ici,
 * avant tout DTO : écran et API ne peuvent pas recevoir un coût qu'elles n'ont pas le droit d'afficher.
 *
 * shortcut : le fait du jour est recalculé à chaque lecture (un projet, deux requêtes), ce qui suffit à US-007 (la saisie
 * d'un reste à faire est visible à la lecture suivante) ; à remplacer par la lecture du fait, mis à jour par les
 * événements ImportTermine et ResteAFaireSaisi, quand le volume ou les alertes (US-009+) l'exigeront.
 */
final readonly class IndicateursProjetHandler
{
    /** @param string $seuilEcartMarge points d'écart de marge au-delà desquels l'écart est rouge (paramètre app.marge.seuil_ecart_rouge) */
    public function __construct(
        private RecalculerFaitsHandler $recalculer,
        private ContratProjets $contrats,
        private CoutsConsommes $couts,
        private MasquageCouts $masquage,
        private Horloge $horloge,
        private string $seuilEcartMarge,
    ) {}

    /** @throws ProjetIntrouvable */
    public function __invoke(string $projetId): IndicateursProjet
    {
        $au = new \DateTimeImmutable($this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $fait = ($this->recalculer)(new RecalculerFaits($projetId, $au));
        $contrat = $this->contrats->contrat($projetId) ?? throw ProjetIntrouvable::pourId($projetId);

        $consomme = $fait->consomme();
        $resteAFaire = $fait->resteAFaire();
        $atterrissage = Atterrissage::calculer($consomme, $resteAFaire);
        // Tant que le budget n'est pas révisé, il vaut le vendu ; sans vendu non plus, pas de budget à comparer.
        $budget = $contrat->budgetRevise ?? ($contrat->venduJours->estNul() ? null : $contrat->venduJours);

        $marges = MargesProjet::calculer($contrat, $this->couts->coutConsomme($projetId, $au), $consomme, $resteAFaire, $this->masquage, Quantite::depuis($this->seuilEcartMarge));

        return new IndicateursProjet(
            $projetId,
            $au,
            $contrat->venduJours->enTexte(),
            $contrat->montantContrat,
            $consomme->enTexte(),
            $resteAFaire?->enTexte(),
            new IndicateurCalcule(Atterrissage::FORMULE, ['consomme' => $consomme->enTexte(), 'reste_a_faire' => $resteAFaire?->enTexte()], $atterrissage?->enTexte()),
            new IndicateurCalcule(Derive::FORMULE, ['atterrissage' => $atterrissage?->enTexte(), 'budget_revise' => $budget?->enTexte()], Derive::jours($atterrissage, $budget)?->enTexte()),
            Derive::pourcentage($atterrissage, $budget),
            new IndicateurCalcule(Avancement::FORMULE, ['consomme' => $consomme->enTexte(), 'atterrissage' => $atterrissage?->enTexte()], Avancement::pourcentage($consomme, $atterrissage)),
            $marges->vendue,
            $marges->aTerminaison,
            $marges->ecart,
        );
    }
}
