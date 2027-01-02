<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\RejouerImportHandler;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\ImportNonRejouable;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\ImportsEnMemoire;
use App\Tests\Support\Integration\PlanificateurEnMemoire;
use App\Tests\Support\Integration\SourcesEnMemoire;
use PHPUnit\Framework\TestCase;

final class RejouerImportHandlerTest extends TestCase
{
    private ImportsEnMemoire $imports;
    private PlanificateurEnMemoire $planificateur;
    private Import $import;

    protected function setUp(): void
    {
        $this->imports = new ImportsEnMemoire();
        $this->planificateur = new PlanificateurEnMemoire();
        $this->import = Import::recevoir('imp-1', (new SourcesEnMemoire())->source, TypeObjet::Temps, new \DateTimeImmutable('2026-12-28T10:00:00+01:00'));
        $this->imports->enregistrer($this->import);
    }

    public function testUnImportTermineAvecSonFichierRepartEtEstPlanifieDeNouveau(): void
    {
        $this->import->conserverFichier('/stock/1.csv');
        $this->import->appliquer(5, new \DateTimeImmutable());

        $this->handler()('imp-1');

        self::assertSame(StatutImport::Recu, $this->import->statut);
        self::assertEquals([new ImporterLot('imp-1', '/stock/1.csv')], $this->planificateur->messages);
    }

    public function testSansFichierConserveLImportNEstPasRejouable(): void
    {
        $this->import->appliquer(5, new \DateTimeImmutable());

        $this->expectException(ImportNonRejouable::class);

        $this->handler()('imp-1');
    }

    // Le fichier de plus de 7 jours est refusé même si la purge planifiée ne l'a pas encore supprimé : la règle ne dépend pas du passage de la tâche.
    public function testUnFichierDeposeDepuisPlusDeSeptJoursDemandeUnNouveauDepotAvecUnMessageClair(): void
    {
        $ancien = Import::recevoir('imp-2', $this->import->source, TypeObjet::Temps, new \DateTimeImmutable('2026-12-22T09:00:00+01:00'));
        $ancien->conserverFichier('/stock/2.csv');
        $ancien->appliquer(5, new \DateTimeImmutable('2026-12-22T09:05:00+01:00'));
        $this->imports->enregistrer($ancien);

        try {
            $this->handler()('imp-2');
            self::fail('Un fichier de plus de 7 jours ne se rejoue pas.');
        } catch (ImportNonRejouable $erreur) {
            self::assertStringContainsString('7 jours', $erreur->getMessage());
            self::assertStringContainsString('déposez-le de nouveau', $erreur->getMessage());
            self::assertSame([], $this->planificateur->messages);
        }
    }

    public function testSansFichierConserveLeMessageDitLaDureeDeConservation(): void
    {
        $this->import->appliquer(5, new \DateTimeImmutable());

        try {
            $this->handler()('imp-1');
            self::fail('Sans fichier, pas de rejeu.');
        } catch (ImportNonRejouable $erreur) {
            self::assertStringContainsString('7 jours', $erreur->getMessage());
        }
    }

    public function testUnImportEnCoursNEstPasRejouable(): void
    {
        $this->import->conserverFichier('/stock/1.csv');

        try {
            $this->handler()('imp-1');
            self::fail('Un import en cours ne se rejoue pas.');
        } catch (ImportNonRejouable) {
            self::assertSame([], $this->planificateur->messages);
        }
    }

    public function testUnImportInconnuEstSignale(): void
    {
        $this->expectException(ImportInconnu::class);

        $this->handler()('absent');
    }

    private function handler(): RejouerImportHandler
    {
        return new RejouerImportHandler($this->imports, $this->planificateur, new HorlogeFixe(new \DateTimeImmutable('2026-12-30T10:00:00+01:00')));
    }
}
