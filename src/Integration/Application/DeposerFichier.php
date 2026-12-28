<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Application;

/** Dépôt d'un fichier : `type` est la valeur de TypeObjet (« temps », « projets »…). */
final readonly class DeposerFichier
{
    public function __construct(public string $source, public string $type, public string $cheminTemporaire) {}
}
