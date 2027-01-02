<?php

declare(strict_types=1);

// Story: US-002, US-004, US-005

namespace App\Integration\Application;

use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\EcritureEchouee;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\StockageFichiers;
use App\Integration\Domain\Transaction;
use App\Integration\Domain\ValidateurLigne;
use App\Shared\Application\ProjetsModifies;
use App\Shared\Domain\Horloge;

/**
 * Validation, anomalies puis écriture par paquets de 500, le tout en une transaction : un import s'applique en entier ou pas du tout. Le fichier est supprimé une fois traité,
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
        private Transaction $transaction,
        private ProjetsModifies $projets,
    ) {}

    public function __invoke(ImporterLot $message): void
    {
        $import = $this->imports->parId($message->importId) ?? throw ImportInconnu::pourId($message->importId);
        $aGarder = !$import->statut->estTermine() && $this->traiterOuRejeter($import, $message->emplacement);

        // Pas de suppression si une erreur inattendue remonte : Messenger rejoue le message avec le même fichier.
        if (!$aGarder) {
            $this->libererLeFichier($import, $message->emplacement);
        }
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

    /** @return bool vrai si le fichier doit rester pour rejouer après un échec d'écriture (erreur de base, pas un fichier invalide) */
    private function traiterOuRejeter(Import $import, string $emplacement): bool
    {
        try {
            $this->traiter($import, $emplacement);

            return false;
        } catch (FichierInvalide) {
            $this->rejeter($import);

            return false;
        } catch (EcritureEchouee) {
            $this->rejeter($import);

            return true;
        }
    }

    private function rejeter(Import $import): void
    {
        $import->rejeter();
        $this->imports->enregistrer($import);
    }

    // Tout le lot dans une seule transaction : une erreur (base, fichier illisible en cours de route) n'en laisse rien.
    private function traiter(Import $import, string $emplacement): void
    {
        $lot = $this->adaptateur->lire($emplacement, $import->source->code, $import->typeObjet);
        $import->valider();
        $this->imports->enregistrer($import);

        $total = $this->transaction->dans(function () use ($import, $lot): int {
            $this->imports->marquerAnomaliesResolues($import);
            $total = 0;
            foreach ($lot->paquets(self::TAILLE_PAQUET) as $paquet) {
                $total += \count($paquet);
                $this->appliquerPaquet($import, $paquet);
            }
            $this->imports->fusionnerAnomaliesRepetees($import);

            return $total;
        });

        $import->appliquer($total, $this->horloge->maintenant(), $lot->donneesAu);
        $this->imports->enregistrer($import);
        // Après la transaction : les chiffres sont visibles du worker qui recalcule les alertes (US-016).
        $this->projets->tous();
    }

    /** @param list<LigneImport> $paquet */
    private function appliquerPaquet(Import $import, array $paquet): void
    {
        $problemes = [];
        $valides = [];
        foreach ($paquet as $ligne) {
            $probleme = $ligne->constat ?? $this->validateur->verifier($import->typeObjet, $ligne);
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
