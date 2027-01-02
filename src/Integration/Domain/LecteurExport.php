<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Domain;

/** Lit un export de bout en bout avant son dépôt : un fichier fautif est refusé ici, avant toute écriture. */
interface LecteurExport
{
    /** @throws FichierInvalide la première ligne fautive est nommée, jamais son contenu */
    public function resumer(string $chemin): ResumeExport;
}
