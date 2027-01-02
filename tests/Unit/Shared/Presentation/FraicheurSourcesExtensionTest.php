<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation;

use App\Shared\Application\FraicheurSource;
use App\Shared\Application\FraicheurSources;
use App\Shared\Presentation\FraicheurSourcesExtension;
use App\Tests\Support\Integration\HorlogeFixe;
use PHPUnit\Framework\TestCase;

// US-023 (TASK-285) : la mention de fraîcheur ne porte que Everwin et Float, dans cet ordre, une seule liste pour tous les écrans.
final class FraicheurSourcesExtensionTest extends TestCase
{
    private const string MAINTENANT = '2027-01-18T10:00:00+01:00';

    public function testSeulesEverwinEtFloatSontAfficheesDansCetOrdre(): void
    {
        $sources = $this->sources([
            new FraicheurSource('csv_float', 'Export CSV Float', new \DateTimeImmutable('2027-01-10T06:00:00+01:00'), true),
            new FraicheurSource('float_api', 'API Float', new \DateTimeImmutable('2027-01-14T06:00:00+01:00'), true),
            new FraicheurSource('csv_everwin', 'Export CSV Everwin', new \DateTimeImmutable('2027-01-18T06:00:00+01:00'), false),
        ]);

        self::assertSame(['everwin', 'float'], array_map(static fn($s): string => $s->cle, $sources));
        self::assertSame(['Everwin', 'Float'], array_map(static fn($s): string => $s->libelle, $sources));
    }

    public function testUneSourceAncienneDitSonAncienneteEnJoursEntiers(): void
    {
        $float = $this->sources([new FraicheurSource('float_api', 'API Float', new \DateTimeImmutable('2027-01-14T06:00:00+01:00'), true)])[1];

        self::assertTrue($float->ancienne);
        self::assertSame(4, $float->jours);
        self::assertSame('ancienne (4 jours)', $float->libelleAnciennete());
        self::assertSame('14/01 06:00', $float->date());
    }

    public function testUnJourSeDitAuSingulier(): void
    {
        $float = $this->sources([new FraicheurSource('float_api', 'API Float', new \DateTimeImmutable('2027-01-17T09:00:00+01:00'), true)])[1];

        self::assertSame('ancienne (1 jour)', $float->libelleAnciennete());
    }

    public function testUneSourceSansImportOuAbsenteDitAucunImportSansDate(): void
    {
        $sources = $this->sources([new FraicheurSource('csv_everwin', 'Export CSV Everwin', null, false)]);

        self::assertTrue($sources[0]->aucunImport());
        self::assertNull($sources[0]->date());
        self::assertTrue($sources[1]->aucunImport(), 'Float est absente de la base : « aucun import », jamais une date inventée.');
        self::assertFalse($sources[1]->ancienne);
    }

    // US-067 : la tuile « Float » prend la source la plus récente entre l'API et l'export CSV « people ».
    public function testLaTuileFloatPrendLExportPeopleQuandIlEstPlusRecentQueLApi(): void
    {
        $float = $this->sources([
            new FraicheurSource('float_api', 'API Float', new \DateTimeImmutable('2027-01-14T06:00:00+01:00'), true),
            new FraicheurSource('float-people', 'Float (export CSV)', new \DateTimeImmutable('2027-01-17T10:21:00+01:00'), false),
        ])[1];

        self::assertSame('17/01 10:21', $float->date());
        self::assertFalse($float->ancienne);
    }

    public function testLaTuileFloatResteCelleDeLApiQuandElleEstLaPlusRecente(): void
    {
        $float = $this->sources([
            new FraicheurSource('float_api', 'API Float', new \DateTimeImmutable('2027-01-17T06:00:00+01:00'), false),
            new FraicheurSource('float-people', 'Float (export CSV)', new \DateTimeImmutable('2027-01-10T10:21:00+01:00'), true),
        ])[1];

        self::assertSame('17/01 06:00', $float->date());
    }

    public function testLaTuileFloatSansAucuneDonneeResteVide(): void
    {
        $float = $this->sources([new FraicheurSource('float-people', 'Float (export CSV)', null, false)])[1];

        self::assertTrue($float->aucunImport());
    }

    /**
     * @param list<FraicheurSource> $existantes
     *
     * @return list<\App\Shared\Presentation\FraicheurSourceVue>
     */
    private function sources(array $existantes): array
    {
        $port = new class ($existantes) implements FraicheurSources {
            /** @param list<FraicheurSource> $sources */
            public function __construct(private readonly array $sources) {}

            public function parSource(): array
            {
                return $this->sources;
            }
        };

        return (new FraicheurSourcesExtension($port, new HorlogeFixe(new \DateTimeImmutable(self::MAINTENANT))))->sources();
    }
}
