<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\EnregistrerCorrespondance;
use App\Integration\Application\EnregistrerCorrespondanceHandler;
use App\Integration\Domain\CorrespondanceInvalide;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\CorrespondancesEnMemoire;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\ReferentielEnMemoire;
use App\Tests\Support\Integration\SourcesEnMemoire;
use PHPUnit\Framework\TestCase;

final class EnregistrerCorrespondanceHandlerTest extends TestCase
{
    private CorrespondancesEnMemoire $correspondances;
    private SourcesEnMemoire $sources;
    private HorlogeFixe $horloge;

    protected function setUp(): void
    {
        $this->correspondances = new CorrespondancesEnMemoire();
        $this->sources = new SourcesEnMemoire();
        $this->horloge = new HorlogeFixe();
    }

    public function testUneCorrespondanceVersUnObjetExistantEstEnregistreeAvecSonAuteurEtSaDate(): void
    {
        $this->handler(['collaborateurs' => ['col-1']])($this->commande('col-1'));

        $correspondance = $this->correspondances->parCle($this->sources->source, TypeObjet::Collaborateurs, 'C999');
        self::assertNotNull($correspondance);
        self::assertSame('col-1', $correspondance->idInterne);
        self::assertSame('admin', $correspondance->creePar);
        self::assertSame($this->horloge->instant, $correspondance->creeLe);
    }

    public function testUneCibleInexistanteEstRefusee(): void
    {
        $this->expectException(CorrespondanceInvalide::class);

        try {
            $this->handler(['collaborateurs' => ['col-1']])($this->commande('absent'));
        } finally {
            self::assertSame([], $this->correspondances->toutes());
        }
    }

    public function testUnTypeQuiNEstPasUneReferenceEstRefuse(): void
    {
        $this->expectException(CorrespondanceInvalide::class);

        $this->handler(['temps' => ['t-1']])(new EnregistrerCorrespondance('csv_everwin', 'temps', 'T9', 't-1', 'admin'));
    }

    public function testUnTypeInconnuEstRefuse(): void
    {
        $this->expectException(CorrespondanceInvalide::class);

        $this->handler()(new EnregistrerCorrespondance('csv_everwin', 'planetes', 'P', 'x', 'admin'));
    }

    public function testUneSourceInconnueEstSignalee(): void
    {
        $this->expectException(SourceInconnue::class);

        $this->handler()(new EnregistrerCorrespondance('inconnue', 'collaborateurs', 'C999', 'col-1', 'admin'));
    }

    public function testRelierDeNouveauLaMemeCleCorrigeLaCorrespondanceSansLaDupliquer(): void
    {
        $handler = $this->handler(['collaborateurs' => ['col-1', 'col-2']]);
        $handler($this->commande('col-1'));

        $handler(new EnregistrerCorrespondance('csv_everwin', 'collaborateurs', 'C999', 'col-2', 'autre-admin'));

        self::assertCount(1, $this->correspondances->toutes());
        $correspondance = $this->correspondances->toutes()[0];
        self::assertSame('col-2', $correspondance->idInterne);
        self::assertSame('autre-admin', $correspondance->creePar);
    }

    /** @param array<string, list<string>> $ids */
    private function handler(array $ids = []): EnregistrerCorrespondanceHandler
    {
        return new EnregistrerCorrespondanceHandler($this->sources, $this->correspondances, new ReferentielEnMemoire($ids), $this->horloge);
    }

    private function commande(string $idInterne): EnregistrerCorrespondance
    {
        return new EnregistrerCorrespondance('csv_everwin', 'collaborateurs', 'C999', $idInterne, 'admin');
    }
}
