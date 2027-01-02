<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation;

use App\Shared\Application\FraicheurSource;
use App\Shared\Application\FraicheurSources;
use App\Shared\Domain\RaisonIndisponibilite;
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

    // US-068 CA-1 : le bandeau dit la date de la dernière valeur et nomme la source.
    public function testUneSourceIndisponibleDonneUnBandeauAvecSaDerniereValeur(): void
    {
        $bandeaux = $this->bandeaux([
            $this->float('2027-01-14T06:00:00+01:00', RaisonIndisponibilite::ImportEnEchec),
            new FraicheurSource('csv_everwin', 'Export CSV Everwin', new \DateTimeImmutable('2027-01-18T06:00:00+01:00'), false),
        ]);

        self::assertCount(1, $bandeaux);
        self::assertSame('Valeurs au 14/01 à 06:00 : la source Float est indisponible', $bandeaux[0]->titre);
        self::assertStringContainsString('le dernier import de Float a échoué', $bandeaux[0]->detail);
        self::assertStringContainsString('ceux d’Everwin sont à jour', $bandeaux[0]->detail);
        self::assertFalse($bandeaux[0]->versImports);
    }

    // US-068 CA-2 : chaque source garde sa date.
    public function testDeuxSourcesIndisponiblesGardentChacuneLeurDate(): void
    {
        $bandeaux = $this->bandeaux([
            $this->float('2027-01-14T06:00:00+01:00', RaisonIndisponibilite::ImportEnEchec),
            new FraicheurSource('csv_everwin', 'Export CSV Everwin', new \DateTimeImmutable('2027-01-15T06:00:00+01:00'), true, false, RaisonIndisponibilite::AucunImportRecent, 48),
        ]);

        self::assertSame('Deux sources sont indisponibles : valeurs au 14/01 (Float) et au 15/01 (Everwin)', $bandeaux[0]->titre);
        self::assertStringContainsString('Everwin : aucun import depuis 48 heures ouvrées', $bandeaux[0]->detail);
    }

    // US-068 CA-4 : jamais zéro, un renvoi vers Imports.
    public function testUneSourceSansAucuneDonneeLeDitEtRenvoieVersImports(): void
    {
        $bandeaux = $this->bandeaux([
            new FraicheurSource('float-people', 'Float (export CSV)', null, false, false, RaisonIndisponibilite::AucuneDonnee),
            new FraicheurSource('csv_everwin', 'Export CSV Everwin', new \DateTimeImmutable('2027-01-18T06:00:00+01:00'), false),
        ]);

        self::assertSame('Aucune donnée importée depuis Float', $bandeaux[0]->titre);
        self::assertTrue($bandeaux[0]->versImports);
    }

    public function testToutesLesSourcesDisponiblesNeDonnentAucunBandeau(): void
    {
        self::assertSame([], $this->bandeaux([
            new FraicheurSource('float_api', 'API Float', new \DateTimeImmutable('2027-01-18T06:00:00+01:00'), false),
            new FraicheurSource('csv_everwin', 'Export CSV Everwin', new \DateTimeImmutable('2027-01-18T06:00:00+01:00'), false),
        ]));
    }

    public function testLaMentionDUneSourceIndisponibleLeDitEnToutesLettres(): void
    {
        $float = $this->sources([$this->float('2027-01-14T06:00:00+01:00', RaisonIndisponibilite::ImportEnEchec)])[1];

        self::assertTrue($float->indisponible());
        self::assertFalse($float->aucuneDonnee());
        self::assertSame('14/01 06:00', $float->date());
    }

    private function float(string $le, RaisonIndisponibilite $raison): FraicheurSource
    {
        return new FraicheurSource('float_api', 'API Float', new \DateTimeImmutable($le), true, false, $raison, 48);
    }

    /**
     * @param list<FraicheurSource> $existantes
     *
     * @return list<\App\Shared\Presentation\BandeauSourcesVue>
     */
    private function bandeaux(array $existantes): array
    {
        return $this->extension($existantes)->bandeaux();
    }

    /**
     * @param list<FraicheurSource> $existantes
     *
     * @return list<\App\Shared\Presentation\FraicheurSourceVue>
     */
    private function sources(array $existantes): array
    {
        return $this->extension($existantes)->sources();
    }

    /** @param list<FraicheurSource> $existantes */
    private function extension(array $existantes): FraicheurSourcesExtension
    {
        $port = new class ($existantes) implements FraicheurSources {
            /** @param list<FraicheurSource> $sources */
            public function __construct(private readonly array $sources) {}

            public function parSource(): array
            {
                return $this->sources;
            }
        };

        return new FraicheurSourcesExtension($port, new HorlogeFixe(new \DateTimeImmutable(self::MAINTENANT)));
    }
}
