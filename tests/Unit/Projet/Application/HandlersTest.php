<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\ListerProjets\ListerProjets;
use App\Projet\Application\ListerProjets\ListerProjetsHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\ProjetLecture;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\PerimetreProjets;
use PHPUnit\Framework\TestCase;

final class HandlersTest extends TestCase
{
    public function testLaListeEstDemandeeAuPerimetreCourantEtAuTriDemande(): void
    {
        $lecture = new class implements ProjetLecture {
            public ?PerimetreProjets $perimetre = null;
            public ?ColonneTri $tri = null;
            public ?bool $descendant = null;

            public function lister(PerimetreProjets $perimetre, ColonneTri $tri, bool $descendant): array
            {
                [$this->perimetre, $this->tri, $this->descendant] = [$perimetre, $tri, $descendant];

                return [new ProjetConsomme('i', 'c', 'n', 'k', 'regie', 'camille-cp', '2.50')];
            }

            public function trouver(string $id): ?ProjetConsomme
            {
                return null;
            }
        };
        $perimetre = PerimetreProjets::deChefDeProjet('camille-cp');
        $courant = new class ($perimetre) implements PerimetreCourant {
            public function __construct(private readonly PerimetreProjets $perimetre) {}

            public function obtenir(): PerimetreProjets
            {
                return $this->perimetre;
            }
        };

        $projets = (new ListerProjetsHandler($lecture, $courant))(new ListerProjets(ColonneTri::Consomme, true));

        self::assertCount(1, $projets);
        self::assertSame($perimetre, $lecture->perimetre);
        self::assertSame(ColonneTri::Consomme, $lecture->tri);
        self::assertTrue($lecture->descendant);
    }

    public function testVoirUnProjetInconnuEstUneErreurMetier(): void
    {
        $lecture = new class implements ProjetLecture {
            public function lister(PerimetreProjets $perimetre, ColonneTri $tri, bool $descendant): array
            {
                return [];
            }

            public function trouver(string $id): ?ProjetConsomme
            {
                return 'connu' === $id ? new ProjetConsomme('connu', 'c', 'n', 'k', 'regie', 'u', '0.00') : null;
            }
        };
        $voir = new VoirProjetHandler($lecture);

        self::assertSame('connu', $voir('connu')->id);
        $this->expectException(ProjetInconnu::class);
        $voir('inconnu');
    }
}
