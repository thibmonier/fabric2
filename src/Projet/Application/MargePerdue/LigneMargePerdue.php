<?php

declare(strict_types=1);

// Story: US-059

namespace App\Projet\Application\MargePerdue;

/** Un projet critique chiffré du tableau de l'accueil : ses deux marges (pourcentages à 2 décimales) et sa marge perdue en euros (texte à 2 décimales, 0 si la marge à terminaison atteint la vendue). */
final readonly class LigneMargePerdue
{
    public function __construct(public string $id, public string $nom, public string $client, public string $margeVendue, public string $margeATerminaison, public string $euros) {}
}
