<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/** Une ligne du format commun ; `numero` est sa position dans le fichier source (en-têtes = ligne 1). */
final readonly class LigneImport
{
    /** @param array<string, string> $valeurs en-tête => texte brut */
    public function __construct(public int $numero, public array $valeurs) {}

    public function valeur(string $champ): string
    {
        return trim($this->valeurs[$champ] ?? '');
    }

    public function cleSource(): string
    {
        return $this->valeur(TypeObjet::CLE);
    }
}
