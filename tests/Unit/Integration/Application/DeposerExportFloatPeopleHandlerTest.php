<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\DeposerExportFloatPeople;
use App\Integration\Application\DeposerExportFloatPeopleHandler;
use App\Integration\Application\DeposerFichierHandler;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\LecteurExport;
use App\Integration\Domain\ResumeExport;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\AdaptateurFictif;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\ImportsEnMemoire;
use App\Tests\Support\Integration\PlanificateurEnMemoire;
use App\Tests\Support\Integration\SourcesEnMemoire;
use App\Tests\Support\Integration\StockageEnMemoire;
use PHPUnit\Framework\TestCase;

// US-067, TASK-514 : un export Float se dépose une fois et alimente les deux types, affectations puis absences.
final class DeposerExportFloatPeopleHandlerTest extends TestCase
{
    private ImportsEnMemoire $imports;
    private PlanificateurEnMemoire $planificateur;
    private StockageEnMemoire $stockage;

    protected function setUp(): void
    {
        $this->imports = new ImportsEnMemoire();
        $this->planificateur = new PlanificateurEnMemoire();
        $this->stockage = new StockageEnMemoire();
        $this->stockage->contenus['/tmp/php1'] = "export fictif\n";
    }

    public function testUnDepotCreeDeuxImportsAffectationsPuisAbsencesSansConflit(): void
    {
        $depose = $this->handler()(new DeposerExportFloatPeople('/tmp/php1', 'export.csv'));

        $affectations = $this->imports->parId($depose->idAffectations);
        $absences = $this->imports->parId($depose->idAbsences);
        self::assertNotNull($affectations);
        self::assertNotNull($absences);
        self::assertSame(TypeObjet::Affectations, $affectations->typeObjet);
        self::assertSame(TypeObjet::Absences, $absences->typeObjet);
        self::assertSame('export.csv', $absences->nomFichier);
        self::assertCount(2, $this->planificateur->messages);
    }

    public function testLeResumeLuDansLeFichierEstRendu(): void
    {
        $depose = $this->handler()(new DeposerExportFloatPeople('/tmp/php1'));

        self::assertSame('Atelier Fictif', $depose->resume->organisation);
        self::assertSame(14, $depose->resume->personnes);
    }

    public function testUnFichierIllisibleEstRefuseAvantToutDepot(): void
    {
        $this->expectException(FichierInvalide::class);
        try {
            $this->handler(FichierInvalide::ligneFautive(47, 'heures illisibles'))(new DeposerExportFloatPeople('/tmp/php1'));
        } finally {
            self::assertSame([], $this->imports->imports);
            self::assertSame([], $this->planificateur->messages);
        }
    }

    public function testUnImportDuMemeTypeEnCoursBloque(): void
    {
        $this->handler()(new DeposerExportFloatPeople('/tmp/php1'));
        $this->stockage->contenus['/tmp/php2'] = "autre export\n";

        $this->expectException(ImportEnCours::class);
        $this->handler()(new DeposerExportFloatPeople('/tmp/php2'));
    }

    private function handler(?FichierInvalide $refus = null): DeposerExportFloatPeopleHandler
    {
        $lecteur = new class ($refus) implements LecteurExport {
            public function __construct(private readonly ?FichierInvalide $refus) {}

            public function resumer(string $chemin): ResumeExport
            {
                if ($this->refus instanceof FichierInvalide) {
                    throw $this->refus;
                }

                return new ResumeExport('Atelier Fictif', new \DateTimeImmutable('2027-01-02 10:21'), '2026-12-28', '2027-03-15', 12, 14, 126, 9);
            }
        };
        $deposer = new DeposerFichierHandler(new SourcesEnMemoire('float-people'), new AdaptateurFictif(), $this->stockage, $this->imports, $this->planificateur, new HorlogeFixe());

        return new DeposerExportFloatPeopleHandler($lecteur, $deposer);
    }
}
