<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\LancerImportFloat;
use App\Integration\Application\LancerImportFloatHandler;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\ImportsEnMemoire;
use App\Tests\Support\Integration\PlanificateurEnMemoire;
use PHPUnit\Framework\TestCase;

// US-024 CA-1 : le lancement (Scheduler, commande, API) crée un import Float et le confie à la file de traitement.
final class LancerImportFloatHandlerTest extends TestCase
{
    private ImportsEnMemoire $imports;
    private PlanificateurEnMemoire $planificateur;

    protected function setUp(): void
    {
        $this->imports = new ImportsEnMemoire();
        $this->planificateur = new PlanificateurEnMemoire();
    }

    public function testLeLancementCreeUnImportDAffectationsFloatEtLePlanifie(): void
    {
        $id = $this->handler()(new LancerImportFloat());

        $import = $this->imports->parId($id);
        self::assertNotNull($import);
        self::assertSame('float_api', $import->source->code);
        self::assertSame(TypeObjet::Affectations, $import->typeObjet);
        self::assertSame(StatutImport::Recu, $import->statut);
        self::assertNull($import->emplacement, 'Aucun fichier : la source est une API.');
        self::assertCount(1, $this->planificateur->messages);
        self::assertSame($id, $this->planificateur->messages[0]->importId);
    }

    public function testUnImportFloatDejaEnCoursEstRefuse(): void
    {
        $this->handler()(new LancerImportFloat());

        $this->expectException(ImportEnCours::class);
        $this->handler()(new LancerImportFloat());
    }

    public function testSansLaSourceFloatLeLancementEchoue(): void
    {
        $this->expectException(SourceInconnue::class);
        $this->handler(false)(new LancerImportFloat());
    }

    private function handler(bool $avecSource = true): LancerImportFloatHandler
    {
        $sources = new class ($avecSource) implements SourceRepository {
            public function __construct(private readonly bool $present) {}

            public function parCode(string $code): ?Source
            {
                return $this->present && 'float_api' === $code ? new Source('src-float', 'float_api', 'API Float') : null;
            }

            public function toutes(): array
            {
                return [];
            }
        };

        return new LancerImportFloatHandler($sources, $this->imports, $this->planificateur, new HorlogeFixe());
    }
}
