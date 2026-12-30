<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Application\EvaluerRegles;

use App\Projet\Domain\Centiemes;
use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\EcheanceRepository;
use App\Projet\Domain\EvaluerRegles;
use App\Projet\Domain\FaitsProjet;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\ResteAFaireRepository;
use App\Projet\Domain\SeuilsRepository;
use App\Projet\Domain\StatutCalcule;
use App\Projet\Domain\StatutCalculeProjets;
use App\Shared\Domain\Horloge;

/** Lit les faits d'un projet et applique les règles : calcul pur, partagé par le recalcul (écriture) et l'enregistrement d'un point (lecture). */
final readonly class EvaluationProjet implements StatutCalculeProjets
{
    public function __construct(
        private ChiffresProjet $chiffres,
        private PointHebdoRepository $points,
        private ResteAFaireRepository $restes,
        private SeuilsRepository $seuils,
        private EcheanceRepository $echeances,
        private Horloge $horloge,
    ) {}

    public function evaluer(string $projetId): Evaluation
    {
        $maintenant = $this->horloge->maintenant();
        $resultats = EvaluerRegles::duCdc()->evaluer($this->faits($projetId, $maintenant), $this->seuils->alertes());
        $regle = new RegleEcheanceNonFacturee($this->seuils->echeanceNonFacturee());
        $niveaux = [];
        foreach ($this->echeances->parProjet($projetId) as $echeance) {
            $niveau = $regle->niveau($echeance, $maintenant);
            null === $niveau || $niveaux[] = $niveau;
        }

        return new Evaluation($resultats, $niveaux);
    }

    public function duProjet(string $projetId): StatutCalcule
    {
        return $this->evaluer($projetId)->statut();
    }

    private function faits(string $projetId, \DateTimeImmutable $maintenant): FaitsProjet
    {
        $chiffres = $this->chiffres->duProjet($projetId);
        $lundi = PointHebdo::lundiDe($maintenant);
        $jour = new \DateTimeImmutable($maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $pointDeLaSemaine = null !== $this->points->deLaSemaine($projetId, $lundi);
        $derniereSaisie = $this->restes->derniereSaisieDuProjet($projetId);

        return new FaitsProjet(
            Centiemes::depuis($chiffres->consomme),
            null === $chiffres->budgetRevise ? null : Centiemes::depuis($chiffres->budgetRevise),
            null === $chiffres->atterrissage ? null : Centiemes::depuis($chiffres->atterrissage),
            $pointDeLaSemaine,
            $pointDeLaSemaine || null !== $this->points->precedent($projetId, $lundi),
            (int) $lundi->diff($jour)->days,
            null === $derniereSaisie ? null : (int) (new \DateTimeImmutable($derniereSaisie->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d')))->diff($jour)->days,
        );
    }
}
