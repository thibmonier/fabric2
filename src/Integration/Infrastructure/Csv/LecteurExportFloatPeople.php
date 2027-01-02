<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Infrastructure\Csv;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\LecteurExport;
use App\Integration\Domain\ResumeExport;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Float\FloatPeopleSourceAdapter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Lit l'export « people » en entier, en flux : les lignes fautives font échouer la lecture ici, avant que rien ne soit déposé. */
#[AsAlias(LecteurExport::class)]
final readonly class LecteurExportFloatPeople implements LecteurExport
{
    public function __construct(private FloatPeopleCsv $csv = new FloatPeopleCsv(), private FloatPeopleSourceAdapter $adaptateur = new FloatPeopleSourceAdapter()) {}

    public function resumer(string $chemin): ResumeExport
    {
        $entete = $this->csv->entete($chemin);
        $semaines = $entete->semaines;

        return new ResumeExport(
            $entete->organisation,
            $entete->exporteLe,
            $semaines[0],
            $semaines[max(0, \count($semaines) - 1)],
            \count($semaines),
            $this->personnes($chemin),
            $this->compter($chemin, TypeObjet::Affectations),
            $this->compter($chemin, TypeObjet::Absences),
        );
    }

    /** @throws FichierInvalide */
    private function personnes(string $chemin): int
    {
        $noms = [];
        foreach ($this->csv->lignes($chemin) as $ligne) {
            if (\in_array($ligne->genre, [GenreLignePeople::Affectation, GenreLignePeople::Absence, GenreLignePeople::Planifie, GenreLignePeople::Capacite], true)) {
                $noms[$ligne->nom] = true;
            }
        }

        return \count($noms);
    }

    private function compter(string $chemin, TypeObjet $type): int
    {
        $total = 0;
        foreach ($this->adaptateur->lire($chemin, 'float-people', $type)->lignes as $ligne) {
            $total += null === $ligne->constat ? 1 : 0;
        }

        return $total;
    }
}
