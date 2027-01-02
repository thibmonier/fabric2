<?php

declare(strict_types=1);

// Story: US-002, US-004, US-005

namespace App\Integration\Application;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\StockageFichiers;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Horloge;

// Même handler pour l'écran et l'API. Tout contrôle synchrone a lieu avant la première écriture : un rejet ne laisse rien.
// Un lot est identifié par l'empreinte SHA-256 de son fichier : le redéposer retrouve son import (rejeu, US-005).
final readonly class DeposerFichierHandler
{
    public function __construct(
        private SourceRepository $sources,
        private SourceAdapter $adaptateur,
        private StockageFichiers $stockage,
        private ImportRepository $imports,
        private PlanificateurImport $planificateur,
        private Horloge $horloge,
    ) {}

    /**
     * @return string l'identifiant de l'import à suivre
     *
     * @throws SourceInconnue
     * @throws FichierInvalide
     * @throws ImportEnCours
     */
    public function __invoke(DeposerFichier $commande): string
    {
        $source = $this->sources->parCode($commande->source) ?? throw SourceInconnue::pourCode($commande->source);
        if ($source->estUneApi()) {
            throw FichierInvalide::sourceSansFichier($source->libelle);
        }
        $type = TypeObjet::tryFrom($commande->type) ?? throw FichierInvalide::typeInconnu($commande->type);
        $this->adaptateur->verifier($commande->cheminTemporaire, $type, $source->code);
        // Un export Float alimente deux types à la suite : seul un import du même type en cours bloque.
        if ($this->imports->enCoursPour($source, $source->alimentePlusieursTypes() ? $type : null)) {
            throw ImportEnCours::pourSource($source->code);
        }

        $empreinte = $this->empreinte($source, $type, $commande->cheminTemporaire);
        $existant = $this->imports->parEmpreinte($source, $empreinte);
        if ($existant instanceof Import && $existant->typeObjet !== $type) {
            throw FichierInvalide::dejaDeposeSousUnAutreType($existant->typeObjet);
        }
        if ($existant instanceof Import && $this->estDejaApplique($existant)) {
            $existant->constaterDejaApplique();
            $this->imports->enregistrer($existant);

            return $existant->id;
        }

        $emplacement = $this->stockage->conserver($commande->cheminTemporaire);
        $import = $existant instanceof Import ? $this->rejouer($existant, $emplacement) : $this->recevoir($source, $type, $empreinte, $emplacement);
        $import->nommer($commande->nomFichier);
        $this->imports->enregistrer($import);
        $this->planificateur->planifier(new ImporterLot($import->id, $emplacement));

        return $import->id;
    }

    // Un export Float sert deux types : sans le type dans l'empreinte, le dépôt « absences » retrouverait l'import « affectations » du même fichier.
    private function empreinte(Source $source, TypeObjet $type, string $chemin): string
    {
        $empreinte = $this->stockage->empreinte($chemin);

        return $source->alimentePlusieursTypes() ? hash('sha256', $type->value . ':' . $empreinte) : $empreinte;
    }

    /** Appliqué sans anomalie ouverte : rejouer ne changerait rien. */
    private function estDejaApplique(Import $import): bool
    {
        $applique = StatutImport::Applique === $import->statut || StatutImport::DejaApplique === $import->statut;

        return $applique && 0 === $this->imports->nombresAnomalies([$import])[$import->id];
    }

    private function rejouer(Import $import, string $emplacement): Import
    {
        if (null !== $import->emplacement) {
            $this->stockage->supprimer($import->emplacement);
        }
        $import->rejouer();
        $import->conserverFichier($emplacement);

        return $import;
    }

    private function recevoir(Source $source, TypeObjet $type, string $empreinte, string $emplacement): Import
    {
        $import = Import::recevoir($this->imports->prochaineIdentite(), $source, $type, $this->horloge->maintenant());
        $import->identifier($empreinte);
        $import->conserverFichier($emplacement);

        return $import;
    }
}
