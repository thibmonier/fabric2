<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Application;

/** Dépôt d'un export « people » de Float : un fichier, deux imports (affectations puis absences). */
final readonly class DeposerExportFloatPeople
{
    public function __construct(public string $cheminTemporaire, public ?string $nomFichier = null) {}
}
