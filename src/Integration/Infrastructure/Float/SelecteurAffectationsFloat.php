<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\JetonFloatRefuse;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Client réel dès que le jeton existe (FLOAT_API_TOKEN). Sans jeton, l'adaptateur simulé n'est permis qu'en dev, test et démonstration
 * (ils n'appellent jamais Float) ; ailleurs l'import est refusé, pour ne jamais écrire le jeu fictif dans une base réelle.
 */
#[AsAlias(AffectationsFloat::class)]
final readonly class SelecteurAffectationsFloat implements AffectationsFloat
{
    private const array ENVIRONNEMENTS_SIMULES = ['dev', 'test', 'demo'];

    public function __construct(
        #[Autowire(service: FloatHttpAffectations::class)]
        private AffectationsFloat $reel,
        #[Autowire(service: AffectationsFloatSimulees::class)]
        private AffectationsFloat $simule,
        #[Autowire('%env(string:default::FLOAT_API_TOKEN)%')]
        private string $jeton,
        #[Autowire('%kernel.environment%')]
        private string $environnement,
    ) {}

    public function allocations(): iterable
    {
        if ('' !== trim($this->jeton)) {
            return $this->reel->allocations();
        }

        return \in_array($this->environnement, self::ENVIRONNEMENTS_SIMULES, true) ? $this->simule->allocations() : throw JetonFloatRefuse::absent();
    }
}
