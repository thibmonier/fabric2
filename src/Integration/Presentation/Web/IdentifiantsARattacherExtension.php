<?php

declare(strict_types=1);

// Story: US-038

namespace App\Integration\Presentation\Web;

use App\Integration\Application\ListerIdentifiantsInconnusHandler;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** `identifiants_a_rattacher()` : combien de clés inconnues attendent une correspondance (accueil de l'administration). */
final class IdentifiantsARattacherExtension extends AbstractExtension
{
    public function __construct(private readonly ListerIdentifiantsInconnusHandler $inconnus) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('identifiants_a_rattacher', fn(): int => \count(($this->inconnus)()))];
    }
}
