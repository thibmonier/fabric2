<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\ConsulterImportHandler;
use App\Integration\Application\ListerImportsHandler;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\TypeAnomalie;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\ImportsEnMemoire;
use App\Tests\Support\Integration\SourcesEnMemoire;
use PHPUnit\Framework\TestCase;

final class ConsulterImportHandlerTest extends TestCase
{
    public function testLeSuiviMontreStatutLibelleLignesEtAnomalies(): void
    {
        $imports = new ImportsEnMemoire();
        $import = $this->importer($imports, 'imp-1');
        $import->appliquer(1000, new \DateTimeImmutable('2026-12-28T10:05:00+01:00'));
        $imports->ajouterAnomalies($import, [new ProblemeLigne(7, TypeAnomalie::Valeur, 'jours négatifs')]);

        $suivi = (new ConsulterImportHandler($imports))('imp-1');

        self::assertSame('applique', $suivi->statut);
        self::assertSame('Appliqué', $suivi->libelleStatut);
        self::assertTrue($suivi->termine);
        self::assertSame(1000, $suivi->lignes);
        self::assertSame(1, $suivi->nombreAnomalies);
        self::assertSame('CSV Everwin', $suivi->source);
        self::assertSame('Temps', $suivi->type);
        self::assertSame(7, $suivi->anomalies[0]->ligne);
        self::assertSame('Valeur', $suivi->anomalies[0]->type);
        self::assertSame('jours négatifs', $suivi->anomalies[0]->message);
    }

    public function testUnImportInconnuEstSignale(): void
    {
        $this->expectException(ImportInconnu::class);

        (new ConsulterImportHandler(new ImportsEnMemoire()))('absent');
    }

    public function testLaListeMontreLesPlusRecentsSansLeDetailDesAnomalies(): void
    {
        $imports = new ImportsEnMemoire();
        $this->importer($imports, 'imp-1');
        $deuxieme = $this->importer($imports, 'imp-2');
        $imports->ajouterAnomalies($deuxieme, [new ProblemeLigne(3, TypeAnomalie::Format, 'x')]);

        $liste = (new ListerImportsHandler($imports))();

        self::assertSame(['imp-2', 'imp-1'], array_map(static fn($s): string => $s->id, $liste));
        self::assertSame(1, $liste[0]->nombreAnomalies);
        self::assertSame([], $liste[0]->anomalies);
        self::assertSame(0, $liste[1]->nombreAnomalies);
    }

    private function importer(ImportsEnMemoire $imports, string $id): Import
    {
        $import = Import::recevoir($id, (new SourcesEnMemoire())->source, TypeObjet::Temps, new \DateTimeImmutable('2026-12-28T10:00:00+01:00'));
        $imports->enregistrer($import);

        return $import;
    }
}
