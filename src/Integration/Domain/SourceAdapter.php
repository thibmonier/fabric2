<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/**
 * Port : transforme une source (fichier CSV, API plus tard) en lot au format commun (ADR-004).
 * Un même lot fourni par deux adaptateurs donne les mêmes données écrites (CA-2).
 */
interface SourceAdapter
{
    /**
     * Contrôle bon marché, avant toute écriture : taille et en-têtes. `source` (code) dit d'où vient le fichier quand un même dépôt peut viser plusieurs formats.
     *
     * @throws FichierInvalide
     */
    public function verifier(string $emplacement, TypeObjet $type, string $source = ''): void;

    /** @throws FichierInvalide */
    public function lire(string $emplacement, string $source, TypeObjet $type): LotImport;
}
