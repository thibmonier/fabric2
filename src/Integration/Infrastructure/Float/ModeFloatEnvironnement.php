<?php

declare(strict_types=1);

// Story: US-043

namespace App\Integration\Infrastructure\Float;

use App\Integration\Domain\ModeConnecteurFloat;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Réel seulement si le jeton existe ET FLOAT_ACTIF vaut « 1 » (comme IA_ACTIVE) : poser un jeton ne suffit pas à appeler Float,
 * tant que le PO n'a pas confirmé qu'il est valide (décision du 31/12).
 */
#[AsAlias(ModeConnecteurFloat::class)]
final readonly class ModeFloatEnvironnement implements ModeConnecteurFloat
{
    public function __construct(
        #[Autowire('%env(string:default::FLOAT_API_TOKEN)%')]
        private string $jeton,
        #[Autowire('%env(string:default::FLOAT_ACTIF)%')]
        private string $actif,
    ) {}

    public function estReel(): bool
    {
        return '' !== trim($this->jeton) && '1' === trim($this->actif);
    }
}
