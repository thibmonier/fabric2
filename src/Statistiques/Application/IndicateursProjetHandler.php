<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Application;

use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\Atterrissage;
use App\Statistiques\Domain\Avancement;
use App\Statistiques\Domain\ContratProjets;
use App\Statistiques\Domain\Derive;
use App\Statistiques\Domain\ProjetIntrouvable;

/**
 * Requête unique de l'écran et de l'API : aucun calcul d'indicateur ailleurs que dans les formules du Domain.
 * Le droit PROJET_VOIR est exigé par l'appelant (voter) avant l'appel.
 *
 * shortcut : le fait du jour est recalculé à chaque lecture (un projet, deux requêtes), ce qui suffit à US-007 (la saisie
 * d'un reste à faire est visible à la lecture suivante) ; à remplacer par la lecture du fait, mis à jour par les
 * événements ImportTermine et ResteAFaireSaisi, quand le volume ou les alertes (US-009+) l'exigeront.
 */
final readonly class IndicateursProjetHandler
{
    public function __construct(private RecalculerFaitsHandler $recalculer, private ContratProjets $contrats, private Horloge $horloge) {}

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
        );
    }
}
