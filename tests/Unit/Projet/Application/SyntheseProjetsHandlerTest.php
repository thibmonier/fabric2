<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Acces\Domain\Role;
use App\Projet\Application\Accueil\SyntheseProjetsHandler;
use App\Projet\Application\ListerProjets\ListerProjetsHandler;
use App\Projet\Domain\ProjetConsomme;
use App\Shared\Application\PerimetreCourant;
use App\Shared\Domain\PerimetreProjets;
use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Application\RecalculerFaitsHandler;
use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\CoutConsomme;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SommesFaits;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\LectureEnMemoire;
use App\Tests\Support\Statistiques\ContratsEnMemoire;
use App\Tests\Support\Statistiques\CoutsEnMemoire;
use App\Tests\Support\Statistiques\FaitsEnMemoire;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use App\Tests\Support\Statistiques\SourceFaitsEnMemoire;
use PHPUnit\Framework\TestCase;

// US-035 : la synthèse de l'accueil = la liste triée par dérive + les agrégats des mêmes indicateurs, marges masquées exclues.
final class SyntheseProjetsHandlerTest extends TestCase
{
    public function testLaSyntheseAgregeLesIndicateursDesProjetsVisiblesEtExclutLesMargesMasquees(): void
    {
        $source = new SourceFaitsEnMemoire();
        $contrats = new ContratsEnMemoire();
        $couts = new CoutsEnMemoire();
        foreach ([['a', '60', '50', 6], ['b', '50', '55', 2]] as [$id, $consomme, $reste, $personnes]) {
            $source->avec($id, new SommesFaits(Quantite::depuis($consomme), Quantite::depuis($reste)));
            $contrats->avec($id, new ContratProjet(Quantite::depuis('100'), '100000', null, Quantite::depuis('70000'), Quantite::depuis('0')));
            $couts->avec($id, new CoutConsomme(Quantite::depuis('24000'), $personnes));
        }
        $indicateurs = new IndicateursProjetHandler(new RecalculerFaitsHandler($source, new FaitsEnMemoire()), $contrats, $couts, new MasquageEnMemoire(Role::ChefDeProjet), new HorlogeFixe(), '5.00');
        $perimetre = new class implements PerimetreCourant {
            public function obtenir(): PerimetreProjets
            {
                return PerimetreProjets::tous();
            }
        };
        $lecture = new LectureEnMemoire([new ProjetConsomme('b', 'B', 'Bravo', 'K', 'forfait', 'x', '50.00'), new ProjetConsomme('a', 'A', 'Alpha', 'K', 'forfait', 'x', '60.00')]);

        $synthese = (new SyntheseProjetsHandler(new ListerProjetsHandler($lecture, $perimetre, $indicateurs, new \App\Tests\Support\Projet\SanteEnMemoire(), new \App\Tests\Support\Projet\PointsHebdoEnMemoire(), new HorlogeFixe(), new \App\Statistiques\Application\TendancesAtterrissageHandler(new \App\Tests\Support\Statistiques\TendancesEnMemoire(), new HorlogeFixe()), new \App\Projet\Application\ProchainJalon\ProchainJalonHandler(new \App\Tests\Support\Projet\JalonsEnMemoire(), new HorlogeFixe()))))();

        self::assertSame(['a', 'b'], array_map(static fn($ligne): string => $ligne->projet->id, $synthese->projets));
        self::assertSame(2, $synthese->agregats->projets);
        self::assertSame('7.50', $synthese->agregats->derivePourcentage);
        self::assertSame(1, $synthese->agregats->projetsMasques);
        self::assertNotNull($synthese->agregats->margeATerminaison);
    }
}
