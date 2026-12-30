<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\ListerEchecs\ListerEchecsHandler;
use App\Integration\Domain\EchecsTraitement;
use App\Integration\Domain\EchecTraitement;
use PHPUnit\Framework\TestCase;

// US-016 CA-5 : l'écran Imports liste les traitements en échec, le plus récent d'abord.
final class ListerEchecsHandlerTest extends TestCase
{
    public function testLesEchecsSontListesDuPlusRecentAuPlusAncien(): void
    {
        $port = new class implements EchecsTraitement {
            public function tous(): array
            {
                return [
                    new EchecTraitement('1', 'RecalculerProjetMessage', 'p1', 'Projet A', new \DateTimeImmutable('2027-01-18T09:00:00+01:00'), 'Erreur technique (RuntimeException).'),
                    new EchecTraitement('2', 'RecalculerProjetMessage', 'p2', 'Projet B', new \DateTimeImmutable('2027-01-19T09:00:00+01:00'), 'Erreur technique (RuntimeException).'),
                ];
            }
        };

        $echecs = (new ListerEchecsHandler($port))();

        self::assertSame(['2', '1'], array_map(static fn(EchecTraitement $e): string => $e->id, $echecs));
    }

    public function testSansEchecLaListeEstVide(): void
    {
        self::assertSame([], (new ListerEchecsHandler(new class implements EchecsTraitement {
            public function tous(): array
            {
                return [];
            }
        }))());
    }
}
