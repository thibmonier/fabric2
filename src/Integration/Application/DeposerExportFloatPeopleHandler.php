<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Application;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\LecteurExport;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\TypeObjet;

// L'écran dépose le fichier une fois ; ce handler enchaîne les deux dépôts que l'API fait un par un (POST /api/v1/imports, source float-people).
// Le fichier est lu en entier d'abord : une ligne fautive refuse tout avant le premier dépôt.
final readonly class DeposerExportFloatPeopleHandler
{
    public function __construct(private LecteurExport $lecteur, private DeposerFichierHandler $deposer) {}

    /**
     * @throws FichierInvalide
     * @throws SourceInconnue
     * @throws ImportEnCours
     */
    public function __invoke(DeposerExportFloatPeople $commande): ExportFloatDepose
    {
        $resume = $this->lecteur->resumer($commande->cheminTemporaire);
        $affectations = ($this->deposer)(new DeposerFichier(Source::FLOAT_PEOPLE, TypeObjet::Affectations->value, $commande->cheminTemporaire, $commande->nomFichier));
        $absences = ($this->deposer)(new DeposerFichier(Source::FLOAT_PEOPLE, TypeObjet::Absences->value, $commande->cheminTemporaire, $commande->nomFichier));

        return new ExportFloatDepose($resume, $affectations, $absences);
    }
}
