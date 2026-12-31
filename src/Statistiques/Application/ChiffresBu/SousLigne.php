<?php

declare(strict_types=1);

// Story: US-044

namespace App\Statistiques\Application\ChiffresBu;

/** La phrase sous la valeur d'une tuile (« 110 000 € prévus au mois · 79 % à date ») et les mesures qu'elle résume, pour l'API : nulles quand la donnée manque, jamais un zéro inventé. */
final readonly class SousLigne
{
    /** @param array<string, ?string> $mesures nom de la mesure => valeur texte (« 110000.00 », « 3 ») */
    public function __construct(public string $texte, public array $mesures) {}
}
