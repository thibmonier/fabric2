<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ConsulterEcartsSources\ConsulterEcartsSources;
use App\Integration\Application\ConsulterEcartsSources\ConsulterEcartsSourcesHandler;
use App\Integration\Application\ConsulterEcartsSources\EcartsSources;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Projet\Application\ConsulterTemps\ConsulterTemps;
use App\Projet\Application\ConsulterTemps\ConsulterTempsHandler;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-069 (CA-1 à CA-4, CA-6) : écarts entre Float (planifié ferme) et Everwin (temps) sur PostgreSQL réel. Horloge figée au 16/12/2026 : semaine courante du 14/12, fenêtre du 19/10 au 07/12.
final class EcartsSourcesTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private string $projet;
    private string $personne;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->base = new BaseProjets($this->connexion());
        $this->projet = $this->base->creerProjet();
        $this->personne = $this->base->creerCollaborateur('dev');
    }

    public function testCA1UnPlanifieFermeSansTempsEstUnEcartAvecLesDeuxValeurs(): void
    {
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-12-07', '3');

        $ecarts = $this->ecarts();

        self::assertCount(1, $ecarts->planifiesSansTemps);
        self::assertCount(0, $ecarts->tempsSansAffectation);
        $ligne = $ecarts->planifiesSansTemps[0];
        self::assertSame([300, 0, 300, '2026-12-07', $this->projet, $this->personne], [$ligne->planifie, $ligne->saisi, $ligne->ecart(), $ligne->semaine->format('Y-m-d'), $ligne->projetId, $ligne->personneId]);
        self::assertStringStartsWith('Collaborateur', $ligne->personne);
    }

    public function testCA2UnTempsSansAffectationEstListeDansLAutreFamille(): void
    {
        $this->base->ajouterTempsDe($this->personne, $this->projet, null, '2026-12-08', '2');

        $ecarts = $this->ecarts();

        self::assertCount(0, $ecarts->planifiesSansTemps);
        self::assertCount(1, $ecarts->tempsSansAffectation);
        self::assertSame([0, 200], [$ecarts->tempsSansAffectation[0]->planifie, $ecarts->tempsSansAffectation[0]->saisi]);
    }

    public function testCA3UnEcartSousLaToleranceNEstPasListeEtLaToleranceEstNommee(): void
    {
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-12-07', '0.25');
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-11-30', '0.5');

        $ecarts = $this->ecarts();

        self::assertTrue($ecarts->aucunEcart());
        self::assertSame(50, $ecarts->tolerance);
    }

    public function testLaToleranceSeLitDansLaTableSeuilSansRedeploiement(): void
    {
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-12-07', '0.75');
        self::assertCount(1, $this->ecarts()->planifiesSansTemps);

        $this->connexion()->executeStatement("UPDATE seuil SET valeur = 1 WHERE regle = 'ecart_sources'");

        self::assertTrue($this->ecarts()->aucunEcart());
        self::assertSame(100, $this->ecarts()->tolerance);
    }

    public function testLesSemainesHorsFenetreEtLAffectationProvisoireNeSontPasDesEcarts(): void
    {
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-12-14', '5');
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-10-12', '5');
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-12-07', '5', 'provisoire');

        self::assertTrue($this->ecarts()->aucunEcart());
    }

    public function testLeTempsEtLAffectationDeLaMemeSemaineSeCompensent(): void
    {
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-12-07', '4');
        $this->base->ajouterTempsDe($this->personne, $this->projet, null, '2026-12-08', '2');
        $this->base->ajouterTempsDe($this->personne, $this->projet, null, '2026-12-11', '1.75');

        self::assertTrue($this->ecarts()->aucunEcart(), '4 j planifiés, 3,75 j saisis : 0,25 j sous la tolérance.');
    }

    public function testCA4AucunEcartDonneLaDateDuDernierImportDeChaqueSource(): void
    {
        $this->importer('float-people', '2026-12-15 06:00:00+01:00');
        $this->importer('csv_everwin', '2026-12-14 06:00:00+01:00');

        $ecarts = $this->ecarts();

        self::assertTrue($ecarts->aucunEcart());
        self::assertEquals(new \DateTimeImmutable('2026-12-15 06:00:00+01:00'), $ecarts->floatLe);
        self::assertEquals(new \DateTimeImmutable('2026-12-14 06:00:00+01:00'), $ecarts->everwinLe);
    }

    public function testLesFiltresParProjetEtParSemaineRestreignentLesDeuxListes(): void
    {
        $autre = $this->base->creerProjet();
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-12-07', '3');
        $this->base->ajouterAffectation($autre, $this->personne, '2026-11-30', '2');

        self::assertCount(2, $this->ecarts()->planifiesSansTemps);
        self::assertCount(1, $this->ecarts($this->projet)->planifiesSansTemps);
        self::assertCount(1, $this->ecarts(null, '2026-11-30')->planifiesSansTemps);
        self::assertSame($autre, $this->ecarts(null, '2026-11-30')->planifiesSansTemps[0]->projetId);
        self::assertEqualsCanonicalizing([$this->projet, $autre], array_keys($this->ecarts()->projets), 'Le filtre propose les projets qui ont un écart.');
        self::assertCount(8, $this->ecarts()->semaines);
    }

    /** @return iterable<string, array{?string, ?string}> */
    public static function filtresInvalides(): iterable
    {
        yield 'projet qui n\'est pas un identifiant' => ['pas-un-uuid', null];
        yield 'semaine hors des huit dernières' => [null, '2026-10-12'];
        yield 'semaine qui n\'est pas un lundi' => [null, '2026-12-08'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('filtresInvalides')]
    public function testUnFiltreHorsListeFermeeEstRefuse(?string $projet, ?string $semaine): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->ecarts($projet, $semaine);
    }

    /** CA-6 : les jours « planifiés sans temps » d'un projet sont les « ◆ j non saisis » du détail des temps (US-062). */
    public function testCA6LesJoursPlanifiesSansTempsSontCeuxDuDetailDesTemps(): void
    {
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-12-07', '4');
        $this->base->ajouterTempsDe($this->personne, $this->projet, null, '2026-12-08', '1.5');
        $this->base->ajouterAffectation($this->projet, $this->personne, '2026-11-30', '3');

        $ecarts = $this->ecarts($this->projet);
        $detail = self::getContainer()->get(ConsulterTempsHandler::class)(new ConsulterTemps($this->projet));

        $nonSaisis = 0;
        foreach ($detail->detail->lignes as $ligne) {
            foreach ($ligne->cellules as $cellule) {
                $nonSaisis += $cellule->nonSaisis ?? 0;
            }
        }
        self::assertSame($nonSaisis, array_sum(array_map(static fn($l): int => $l->ecart(), $ecarts->planifiesSansTemps)));
        self::assertSame(550, $nonSaisis);
    }

    private function ecarts(?string $projet = null, ?string $semaine = null): EcartsSources
    {
        return self::getContainer()->get(ConsulterEcartsSourcesHandler::class)(new ConsulterEcartsSources($projet, $semaine));
    }

    private function importer(string $code, string $le): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $sources = self::getContainer()->get(SourceRepository::class);
        // Les fixtures seules créent csv_everwin : le test la pose si elle manque.
        null === $sources->parCode($code) && $this->connexion()->executeStatement('INSERT INTO source (id, code, libelle) VALUES (gen_random_uuid(), :code, :code)', ['code' => $code]);
        $source = $sources->parCode($code) ?? throw new \LogicException($code);
        $date = new \DateTimeImmutable($le);
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Affectations, $date);
        $import->valider();
        $import->appliquer(10, $date);
        $imports->enregistrer($import);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
