<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Infrastructure\Ia;

use App\Projet\Domain\Ia\ConfigurationIa;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** IA_ACTIVE vaut « 1 » pour activer ; absente ou autre, la fonction est coupée (refus par défaut). Relue à chaque appel. */
#[AsAlias(ConfigurationIa::class)]
final readonly class EnvironnementIa implements ConfigurationIa
{
    public function __construct(private string $variable = 'IA_ACTIVE') {}

    public function active(): bool
    {
        $valeur = $_SERVER[$this->variable] ?? $_ENV[$this->variable] ?? getenv($this->variable);

        return '1' === $valeur || 1 === $valeur;
    }
}
