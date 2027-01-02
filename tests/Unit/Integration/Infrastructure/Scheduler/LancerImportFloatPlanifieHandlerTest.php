<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Scheduler;

use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\LancerImportFloatHandler;
use App\Integration\Domain\ModeConnecteurFloat;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceRepository;
use App\Integration\Infrastructure\Scheduler\LancerImportFloatPlanifieHandler;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\ImportsEnMemoire;
use App\Tests\Support\Integration\PlanificateurEnMemoire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-067 (ADR-015) : sans jeton, l'import quotidien de l'API n'est plus lancé en production ; il reste lancé avec le jeu simulé en dev, test et demo.
final class LancerImportFloatPlanifieHandlerTest extends TestCase
{
    private ImportsEnMemoire $imports;

    protected function setUp(): void
    {
        $this->imports = new ImportsEnMemoire();
    }

    public function testSansJetonEnProductionLImportQuotidienNEstPasLance(): void
    {
        $this->declencher(false, 'prod');

        self::assertSame([], $this->imports->derniers(5));
    }

    public function testAvecUnJetonActifEnProductionLImportQuotidienEstLance(): void
    {
        $this->declencher(true, 'prod');

        self::assertCount(1, $this->imports->derniers(5));
    }

    #[DataProvider('environnementsSimules')]
    public function testLeJeuSimuleContinueDeTournerEnDevTestEtDemo(string $environnement): void
    {
        $this->declencher(false, $environnement);

        self::assertCount(1, $this->imports->derniers(5));
    }

    /** @return iterable<string, array{string}> */
    public static function environnementsSimules(): iterable
    {
        yield 'dev' => ['dev'];
        yield 'test' => ['test'];
        yield 'demo' => ['demo'];
    }

    private function declencher(bool $reel, string $environnement): void
    {
        $sources = new class implements SourceRepository {
            public function parCode(string $code): ?Source
            {
                return new Source('src-float', 'float_api', 'API Float');
            }

            public function toutes(): array
            {
                return [];
            }
        };
        $mode = new class ($reel) implements ModeConnecteurFloat {
            public function __construct(private readonly bool $reel) {}

            public function estReel(): bool
            {
                return $this->reel;
            }
        };

        (new LancerImportFloatPlanifieHandler(new LancerImportFloatHandler($sources, $this->imports, new PlanificateurEnMemoire(), new HorlogeFixe()), $mode, $environnement))(new LancerImportFloat());
    }
}
