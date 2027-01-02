<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Csv;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Infrastructure\Csv\FloatPeopleCsv;
use App\Integration\Infrastructure\Csv\GenreLignePeople;
use App\Integration\Infrastructure\Csv\LignePeople;
use PHPUnit\Framework\TestCase;

// US-067 : analyseur de l'export « people » de Float, sur des fichiers entièrement fictifs.
final class FloatPeopleCsvTest extends TestCase
{
    private const string EXPORT = __DIR__ . '/../../../../../fixtures/float-people/export-fictif.csv';

    /** @var list<string> */
    private array $temporaires = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->temporaires);
    }

    public function testLEnteteLitLOrganisationLaDateDExportEtLesDouzeSemainesMalgreLeBom(): void
    {
        $entete = (new FloatPeopleCsv())->entete(self::EXPORT);

        self::assertStringStartsWith("\xEF\xBB\xBF", (string) file_get_contents(self::EXPORT));
        self::assertSame('Atelier Fictif', $entete->organisation);
        self::assertSame('2027-01-02 10:21', $entete->exporteLe->format('Y-m-d H:i'));
        self::assertSame('Europe/Paris', $entete->exporteLe->getTimezone()->getName());
        self::assertCount(12, $entete->semaines);
        self::assertSame('2026-12-28', $entete->semaines[0]);
        self::assertSame('2027-03-15', $entete->semaines[11]);
    }

    // Audit sécurité s9 : l'organisation du préambule est gardée en session, elle est donc bornée.
    public function testLOrganisationDuPreambuleEstBornee(): void
    {
        $contenu = str_repeat('Atelier', 5000) . "\nPeople Schedule export - 02 Jan 2027 10:21 AM\n\n" . "Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\n";

        $entete = (new FloatPeopleCsv())->entete($this->fichier($contenu));

        self::assertSame(FloatPeopleCsv::ORGANISATION_MAX, mb_strlen($entete->organisation));
    }

    public function testLesHeuresSontLuesParSemaineEtConverties(): void
    {
        $lignes = iterator_to_array((new FloatPeopleCsv())->lignes(self::EXPORT), false);

        $premiere = $lignes[0];
        self::assertSame(GenreLignePeople::Affectation, $premiere->genre);
        self::assertSame('Ambre Quenelle', $premiere->nom);
        self::assertSame('Refonte Portail', $premiere->projet);
        self::assertSame('Atelier Lumière Démo', $premiere->client);
        self::assertSame(['2027-01-04' => 40.0, '2027-01-11' => 20.0], $premiere->heures);
    }

    public function testUneLigneSansNomHeriteDeLaPersonnePrecedenteEtUnTimeOffEstUneAbsence(): void
    {
        $absence = $this->premiere(GenreLignePeople::Absence);

        self::assertSame('Ambre Quenelle', $absence->nom);
        self::assertSame(['2027-01-18' => 40.0], $absence->heures);
    }

    public function testLesNotesAvecVirguleEtGuillemetsNeDecalentPasLesColonnes(): void
    {
        self::assertSame(['2027-01-18' => 40.0], $this->premiere(GenreLignePeople::Absence)->heures);
    }

    public function testLesLignesScheduledCapacityEtVidesSontDistinguees(): void
    {
        $genres = array_map(static fn(LignePeople $l): GenreLignePeople => $l->genre, iterator_to_array((new FloatPeopleCsv())->lignes(self::EXPORT), false));

        self::assertSame(
            [GenreLignePeople::Affectation, GenreLignePeople::Absence, GenreLignePeople::Planifie, GenreLignePeople::Capacite, GenreLignePeople::Vide],
            \array_slice($genres, 0, 5),
        );
        self::assertSame(['2027-01-04' => 40.0], $this->premiere(GenreLignePeople::Planifie, 'Basile Tournesol')->heures);
    }

    public function testLesNumerosDeLigneSontCeuxDuFichier(): void
    {
        $premiere = iterator_to_array((new FloatPeopleCsv())->lignes(self::EXPORT), false)[0];

        self::assertSame(7, $premiere->numero);
    }

    public function testUnFichierSansEnteteEstRefuse(): void
    {
        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('Name,Role,Department');

        (new FloatPeopleCsv())->entete(__DIR__ . '/../../../../../fixtures/float-people/export-sans-entete.csv');
    }

    public function testUnFichierVideEstRefuse(): void
    {
        $this->expectException(FichierInvalide::class);

        (new FloatPeopleCsv())->entete($this->fichier(''));
    }

    public function testUneSemaineQuiNEstPasUnLundiEstRefusee(): void
    {
        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('lundi');

        (new FloatPeopleCsv())->entete($this->fichier($this->avecEntete('Name,Role,Department,Task,Project,Client,Time off,Notes,29 Dec 2026')));
    }

    public function testPlusDeDouzeSemainesSontRefusees(): void
    {
        $semaines = implode(',', array_map(static fn(int $i): string => (new \DateTimeImmutable('2026-12-28'))->modify(\sprintf('+%d weeks', $i))->format('d M Y'), range(0, 12)));

        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('12 semaines');

        (new FloatPeopleCsv())->entete($this->fichier($this->avecEntete('Name,Role,Department,Task,Project,Client,Time off,Notes,' . $semaines)));
    }

    public function testDesHeuresIllisiblesNommentLaPremiereLigneFautiveSansReproduireSonContenu(): void
    {
        $fichier = $this->fichier($this->avecEntete("Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\nNomSecret Fictif,,,,Projet,Client,,,beaucoup\n"));

        try {
            iterator_to_array((new FloatPeopleCsv())->lignes($fichier), false);
            self::fail('Le fichier aurait dû être refusé.');
        } catch (FichierInvalide $erreur) {
            self::assertStringContainsString('Ligne 7', $erreur->getMessage());
            self::assertStringNotContainsString('NomSecret', $erreur->getMessage());
            self::assertStringNotContainsString('beaucoup', $erreur->getMessage());
        }
    }

    public function testUnFichierAuDelaDeLaTailleMaximaleEstRefuseAvantLecture(): void
    {
        $chemin = $this->fichier('');
        $poignee = fopen($chemin, 'wb');
        self::assertNotFalse($poignee);
        ftruncate($poignee, FichierInvalide::TAILLE_MAX_OCTETS + 1);
        fclose($poignee);

        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('10 Mo');

        (new FloatPeopleCsv())->entete($chemin);
    }

    public function testLaLectureResteEnMemoireBorneeSurCentMilleLignes(): void
    {
        $chemin = $this->fichier($this->avecEntete("Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\n"));
        $poignee = fopen($chemin, 'ab');
        self::assertNotFalse($poignee);
        for ($i = 0; $i < 100_000; ++$i) {
            fwrite($poignee, "P{$i},,,,Proj,Cli,,,8\n");
        }
        fclose($poignee);
        gc_collect_cycles();
        // Le pic est celui du processus : sans remise à zéro, un pic laissé par un test précédent de la suite fausse la mesure.
        memory_reset_peak_usage();
        $avant = memory_get_usage();

        $total = 0;
        foreach ((new FloatPeopleCsv())->lignes($chemin) as $ligne) {
            $total += \count($ligne->heures);
        }

        self::assertSame(100_000, $total);
        self::assertLessThan(5 * 1024 * 1024, memory_get_peak_usage() - $avant);
    }

    private function premiere(GenreLignePeople $genre, ?string $nom = null): LignePeople
    {
        foreach ((new FloatPeopleCsv())->lignes(self::EXPORT) as $ligne) {
            if ($ligne->genre === $genre && (null === $nom || $ligne->nom === $nom)) {
                return $ligne;
            }
        }
        self::fail('Ligne introuvable.');
    }

    private function avecEntete(string $contenu): string
    {
        return "Atelier Fictif\n02 Jan 2027 10:21 AM\n\nNo filters\n\n" . $contenu;
    }

    private function fichier(string $contenu): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'people');
        self::assertNotFalse($chemin);
        file_put_contents($chemin, $contenu);

        return $this->temporaires[] = $chemin;
    }
}
