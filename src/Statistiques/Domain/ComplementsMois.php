<?php

declare(strict_types=1);

// Story: US-044

namespace App\Statistiques\Domain;

/**
 * Ce que la lecture ajoute aux chiffres d'un mois pour les sous-lignes des tuiles : le montant des échéances prévues au mois (nul quand aucune n'est prévue)
 * et le nombre de personnes facturables sans mission la semaine de la fin de période (nul sans personne facturable). Jamais un zéro pour « inconnu ».
 */
final readonly class ComplementsMois
{
    public function __construct(public ?Quantite $prevu, public ?int $sansMission) {}
}
