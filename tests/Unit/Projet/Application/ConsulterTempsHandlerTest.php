<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\ConsulterTemps\ConsulterTemps;
use App\Projet\Application\ConsulterTemps\ConsulterTempsHandler;
use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\DecoupageTemps;
use App\Projet\Domain\LigneTemps;
use App\Projet\Domain\NatureAffectation;
use App\Shared\Application\FraicheurSource;
use App\Shared\Application\FraicheurSources;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\TempsDetailEnMemoire;
use PHPUnit\Framework\TestCase;

// US-062 : requête du détail des temps : découpage et période validés, temps non saisis, fraîcheur de la source (CA-1 à CA-4).
final class ConsulterTempsHandlerTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private TempsDetailEnMemoire $lecture;
    /** @var list<FraicheurSource> */
    private array $sources = [];

    protected function setUp(): void
    {
        $this->lecture = new TempsDetailEnMemoire();
    }

    public function testParDefautLeDetailCouvreHuitSemainesParPersonneJusquAuDimancheCourant(): void
    {
        $vue = $this->consulter(new ConsulterTemps(self::PROJET));

        self::assertSame(DecoupageTemps::Personne, $vue->detail->decoupage);
        self::assertSame(['2026-11-09', '2026-12-27'], [$vue->du->format('Y-m-d'), $vue->au->format('Y-m-d')]);
        self::assertCount(8, $vue->detail->semaines);
        self::assertSame('2026-12-21', $vue->detail->semaines[7]->format('Y-m-d'));
        self::assertEquals([[new \DateTimeImmutable('2026-11-09'), new \DateTimeImmutable('2026-12-27')]], $this->lecture->appels);
    }

    public function testLaPeriodeSeRamenePleinesSemainesDuLundiAuDimanche(): void
    {
        $vue = $this->consulter(new ConsulterTemps(self::PROJET, 'profil', '2026-12-23', '2027-01-06'));

        self::assertSame(DecoupageTemps::Profil, $vue->detail->decoupage);
        self::assertSame(['2026-12-21', '2027-01-10'], [$vue->du->format('Y-m-d'), $vue->au->format('Y-m-d')]);
        self::assertCount(3, $vue->detail->semaines);
    }

    public function testLesDatesSeSaisissentAussiEnFrancais(): void
    {
        $vue = $this->consulter(new ConsulterTemps(self::PROJET, 'lot', '21/12/2026', '27/12/2026'));

        self::assertSame(['2026-12-21', '2026-12-27'], [$vue->du->format('Y-m-d'), $vue->au->format('Y-m-d')]);
    }

    public function testLeTotalGeneralEstCeluiDesTempsQuelQueSoitLeDecoupage(): void
    {
        $this->lecture->temps = [$this->temps('c1', 'Julie Aubin', 'dev_back', 'Lot A', '2026-12-14', 500), $this->temps('c2', 'Paul Bernard', 'qa', 'Lot B', '2026-12-21', 250)];

        $totaux = array_map(fn(string $d): ?int => $this->consulter(new ConsulterTemps(self::PROJET, $d))->detail->totalGeneral, ['personne', 'profil', 'lot']);

        self::assertSame([750, 750, 750], $totaux);
    }

    public function testUneSemainePasseeAffecteeSansTempsEstSignalee(): void
    {
        $this->lecture->affectations = [new AffectationSemaine(self::PROJET, 'c1', 'Julie Aubin', 'dev_back', new \DateTimeImmutable('2026-12-21'), '3.00', NatureAffectation::Ferme)];

        $vue = $this->consulter(new ConsulterTemps(self::PROJET));

        self::assertSame(300, $vue->detail->lignes[0]->cellules[7]->nonSaisis);
        self::assertSame(1, $vue->detail->signalements[7]);
        self::assertTrue($vue->detail->estVide());
    }

    public function testLaSemaineEnCoursNEstPasSignalee(): void
    {
        $this->lecture->affectations = [new AffectationSemaine(self::PROJET, 'c1', 'Julie Aubin', 'dev_back', new \DateTimeImmutable('2026-12-28'), '3.00', NatureAffectation::Ferme)];

        $vue = $this->consulter(new ConsulterTemps(self::PROJET, 'personne', '2026-12-28', '2027-01-03'));

        self::assertSame([], $vue->detail->lignes);
        self::assertSame([0], $vue->detail->signalements);
    }

    public function testLaFraicheurEstLImportLePlusRecentEtAbsenteSansImport(): void
    {
        self::assertNull($this->consulter(new ConsulterTemps(self::PROJET))->fraicheur);

        $this->sources = [new FraicheurSource('a', 'A', new \DateTimeImmutable('2026-12-20T08:00:00+01:00'), false), new FraicheurSource('b', 'B', null, false), new FraicheurSource('c', 'C', new \DateTimeImmutable('2026-12-27T08:00:00+01:00'), false)];

        self::assertEquals(new \DateTimeImmutable('2026-12-27T08:00:00+01:00'), $this->consulter(new ConsulterTemps(self::PROJET))->fraicheur);
    }

    /** @return iterable<string, array{ConsulterTemps, list<string>}> */
    public static function refus(): iterable
    {
        yield 'découpage hors liste' => [new ConsulterTemps(self::PROJET, 'projet'), ['decoupage']];
        yield 'découpage vide' => [new ConsulterTemps(self::PROJET, ''), ['decoupage']];
        yield 'dates illisibles' => [new ConsulterTemps(self::PROJET, 'personne', 'hier', '2027-13-01'), ['du', 'au']];
        yield 'fin avant début' => [new ConsulterTemps(self::PROJET, 'personne', '2026-12-28', '2026-12-21'), ['au']];
        yield 'plus de 52 semaines' => [new ConsulterTemps(self::PROJET, 'personne', '2025-01-06', '2026-12-27'), ['au']];
    }

    /** @param list<string> $champs */
    #[\PHPUnit\Framework\Attributes\DataProvider('refus')]
    public function testUneDemandeInvalideEstRefuseeAvecUnMessageParChamp(ConsulterTemps $demande, array $champs): void
    {
        try {
            $this->consulter($demande);
            self::fail('La demande doit être refusée.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame($champs, array_keys($erreur->erreurs));
        }
        self::assertSame([], $this->lecture->appels, 'Rien n\'est lu.');
    }

    private function consulter(ConsulterTemps $demande): \App\Projet\Application\ConsulterTemps\TempsDuProjet
    {
        $sources = $this->sources;
        $port = new class ($sources) implements FraicheurSources {
            /** @param list<FraicheurSource> $sources */
            public function __construct(private array $sources) {}

            public function parSource(): array
            {
                return $this->sources;
            }
        };

        // Mercredi 30/12/2026 : la semaine en cours commence le lundi 28/12.
        return (new ConsulterTempsHandler($this->lecture, $port, new HorlogeFixe(new \DateTimeImmutable('2026-12-30T10:00:00+01:00'))))($demande);
    }

    private function temps(string $id, string $nom, ?string $profil, ?string $lot, string $semaine, int $jours): LigneTemps
    {
        return new LigneTemps($id, $nom, $profil, $lot, new \DateTimeImmutable($semaine), $jours);
    }
}
