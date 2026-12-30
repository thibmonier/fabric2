<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Client réel seulement si le jeton existe (FLOAT_API_TOKEN) ; sinon adaptateur simulé : dev, test et démonstration n'appellent jamais Float. */
#[AsAlias(AffectationsFloat::class)]
final readonly class SelecteurAffectationsFloat implements AffectationsFloat
{
    public function __construct(
        #[Autowire(service: FloatHttpAffectations::class)]
        private AffectationsFloat $reel,
        #[Autowire(service: AffectationsFloatSimulees::class)]
        private AffectationsFloat $simule,
        #[Autowire('%env(string:default::FLOAT_API_TOKEN)%')]
        private string $jeton,
    ) {}

    public function allocations(): iterable
    {
        return '' === trim($this->jeton) ? $this->simule->allocations() : $this->reel->allocations();
    }
}
