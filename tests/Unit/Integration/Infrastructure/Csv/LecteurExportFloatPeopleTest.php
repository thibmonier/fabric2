<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Csv;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Infrastructure\Csv\LecteurExportFloatPeople;
use PHPUnit\Framework\TestCase;

// US-067 CA-1 et CA-7 : le résumé vient de la lecture complète du fichier fictif, avant tout dépôt.
final class LecteurExportFloatPeopleTest extends TestCase
{
    private const string EXPORT = __DIR__ . '/../../../../../fixtures/float-people/export-fictif.csv';

    public function testLeResumeNommeLOrganisationLaDateLesSemainesEtLesCompteurs(): void
    {
        $resume = (new LecteurExportFloatPeople())->resumer(self::EXPORT);

        self::assertSame('Atelier Fictif', $resume->organisation);
        self::assertSame('2027-01-02 10:21', $resume->exporteLe->format('Y-m-d H:i'));
        self::assertSame(['2026-12-28', '2027-03-15', 12], [$resume->premiereSemaine, $resume->derniereSemaine, $resume->semaines]);
        self::assertSame([3, 4, 2], [$resume->personnes, $resume->affectations, $resume->absences]);
    }

    public function testUneLigneFautiveRefuseToutEtEstNommeeSansSonContenu(): void
    {
        $chemin = tempnam(sys_get_temp_dir(), 'people');
        self::assertNotFalse($chemin);
        file_put_contents($chemin, "Atelier Fictif\nExport 02 Jan 2027 10:21 AM\n\nName,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\nAmbre Secrète,,,,Refonte,Cli,,,8,5h\nJulie,,,,Refonte,Cli,,,8h\n");

        try {
            (new LecteurExportFloatPeople())->resumer($chemin);
            self::fail('Le fichier fautif aurait dû être refusé.');
        } catch (FichierInvalide $refus) {
            self::assertStringContainsString('6', $refus->getMessage());
            self::assertStringNotContainsString('Julie', $refus->getMessage());
        } finally {
            unlink($chemin);
        }
    }
}
