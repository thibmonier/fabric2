<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\StockageFichiers;
use App\Shared\Domain\Horloge;

/**
 * Un import qui a des anomalies garde son fichier déposé pour le rejeu ; il contient le champ Notes et les motifs d'absence de Float.
 * Il est supprimé 7 jours après le dépôt (le temps est celui de l'Horloge) : au-delà, le rejeu demande un nouveau dépôt.
 */
final readonly class PurgerFichiersImportsHandler
{
    public function __construct(private ImportRepository $imports, private StockageFichiers $stockage, private Horloge $horloge) {}

    public function __invoke(): void
    {
        $maintenant = $this->horloge->maintenant();
        foreach ($this->imports->avecFichierRecuAvant($maintenant->modify('-' . Import::CONSERVATION_JOURS . ' days')) as $import) {
            $import->emplacement && $this->stockage->supprimer($import->emplacement);
            $import->oublierFichier();
            $this->imports->enregistrer($import);
        }
    }
}
