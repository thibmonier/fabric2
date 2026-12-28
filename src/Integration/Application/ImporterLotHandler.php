<?php

declare(strict_types=1);

// Story: US-002, US-004

namespace App\Integration\Application;

use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\StockageFichiers;
use App\Integration\Domain\ValidateurLigne;
use App\Shared\Domain\Horloge;

/**
 * Validation, anomalies puis écriture par paquets de 500 (transaction par paquet). Le fichier est supprimé une fois traité,
 * sauf tant qu'une anomalie reste ouverte : il sert alors au rejeu après correction (US-004).
 * Même traitement quelle que soit la source : seul l'adaptateur change (ADR-004).
 */
final readonly class ImporterLotHandler
{
    public const int TAILLE_PAQUET = 500;

    public function __construct(
        private ImportRepository $imports,
        private SourceAdapter $adaptateur,
        private ValidateurLigne $validateur,
        private EcritureDonnees $ecriture,
        private StockageFichiers $stockage,
        private Horloge $horloge,
    ) {}

    public function __invoke(ImporterLot $message): void
    {
        $import = $this->imports->parId($message->importId) ?? throw ImportInconnu::pourId($message->importId);
        if (!$import->statut->estTermine()) {
            $this->traiterOuRejeter($import, $message->emplacement);
        }

        // Pas de suppression si une erreur inattendue remonte : Messenger rejoue le message avec le même fichier.
        $this->libererLeFichier($import, $message->emplacement);
    }

    private function libererLeFichier(Import $import, string $emplacement): void
    {
        if (StatutImport::Applique === $import->statut && $this->imports->nombresAnomalies([$import])[$import->id] > 0) {
            return;
        }

        $this->stockage->supprimer($emplacement);
        if (null !== $import->emplacement) {
            $import->oublierFichier();
            $this->imports->enregistrer($import);
        }
    }

    private function traiterOuRejeter(Import $import, string $emplacement): void
    {
        try {
            $this->traiter($import, $emplacement);
        } catch (FichierInvalide) {
            // shortcut: un fichier illisible en cours de route (encodage) garde les paquets déjà écrits ; revoir si l'on veut du tout-ou-rien.
            $import->rejeter();
            $this->imports->enregistrer($import);
        }
    }

    private function traiter(Import $import, string $emplacement): void
    {
        $lot = $this->adaptateur->lire($emplacement, $import->source->code, $import->typeObjet);
        $import->valider();
        $this->imports->enregistrer($import);
        $this->imports->marquerAnomaliesResolues($import);

        $total = 0;
        foreach ($lot->paquets(self::TAILLE_PAQUET) as $paquet) {
            $total += \count($paquet);
            $this->appliquerPaquet($import, $paquet);
        }

        $this->imports->fusionnerAnomaliesRepetees($import);
        $import->appliquer($total, $this->horloge->maintenant());
        $this->imports->enregistrer($import);
    }

    /** @param list<LigneImport> $paquet */
    private function appliquerPaquet(Import $import, array $paquet): void
    {
        $problemes = [];
        $valides = [];
        foreach ($paquet as $ligne) {
            $probleme = $this->validateur->verifier($import->typeObjet, $ligne);
            if ($probleme instanceof ProblemeLigne) {
                $problemes[] = $probleme;
            } else {
                $valides[] = $ligne;
            }
        }

        $problemes = [...$problemes, ...$this->ecriture->appliquer($import->source, $import->typeObjet, $valides)];
        $this->imports->ajouterAnomalies($import, $problemes);
    }
}
