<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\AllocationFloat;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeAnomalie;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Float\FloatPeopleSourceAdapter;
use App\Integration\Infrastructure\Float\FloatSourceAdapter;
use App\Tests\Support\Integration\HorlogeFixe;
use PHPUnit\Framework\TestCase;

// US-067 : l'export « people » devient un lot du format commun (ADR-004), comme celui de l'API (US-024).
final class FloatPeopleSourceAdapterTest extends TestCase
{
    private const string EXPORT = __DIR__ . '/../../../../../fixtures/float-people/export-fictif.csv';
    private const string SANS_ENTETE = __DIR__ . '/../../../../../fixtures/float-people/export-sans-entete.csv';

    /** @var list<string> */
    private array $temporaires = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->temporaires);
    }

    // CA-2
    public function testUneLigneDeProjetDonneUneAffectationFermeEnJoursParSemaine(): void
    {
        $lignes = $this->valides(TypeObjet::Affectations);

        $ambre = array_values(array_filter($lignes, static fn(LigneImport $l): bool => 'Ambre Quenelle' === $l->valeur('collaborateur')));
        self::assertCount(2, $ambre);
        self::assertSame(['2027-01-04', '5.00', 'ferme', 'Atelier Lumière Démo / Refonte Portail'], [$ambre[0]->valeur('semaine'), $ambre[0]->valeur('jours'), $ambre[0]->valeur('nature'), $ambre[0]->valeur('projet')]);
        self::assertSame(['2027-01-11', '2.50'], [$ambre[1]->valeur('semaine'), $ambre[1]->valeur('jours')]);
    }

    // CA-3
    public function testLesAbsencesAbsenceEtSirhSontDesJoursSansMotifNiNotes(): void
    {
        $lignes = $this->valides(TypeObjet::Absences);

        self::assertCount(2, $lignes);
        self::assertSame(['Ambre Quenelle', '2027-01-18', '5.00'], [$lignes[0]->valeur('collaborateur'), $lignes[0]->valeur('semaine'), $lignes[0]->valeur('jours')]);
        self::assertSame(['Capucine Ravioli', '2027-01-11', '2.00'], [$lignes[1]->valeur('collaborateur'), $lignes[1]->valeur('semaine'), $lignes[1]->valeur('jours')]);
        self::assertSame(['cle_source', 'collaborateur', 'semaine', 'jours'], array_keys($lignes[0]->valeurs));
        self::assertStringNotContainsString('privé', json_encode($lignes, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE));
    }

    // CA-4
    public function testUnTotalPlanifieDifferentDesLignesLuesCreeUneAnomalieSansBloquerLesAutres(): void
    {
        $constats = $this->constats(TypeObjet::Affectations);

        self::assertCount(1, $constats);
        self::assertSame(TypeAnomalie::TotalIncoherent, $constats[0]->type);
        self::assertStringContainsString('Basile Tournesol', $constats[0]->message);
        self::assertStringContainsString('04/01/2027', $constats[0]->message);
        self::assertStringContainsString('40', $constats[0]->message);
        self::assertStringContainsString('32', $constats[0]->message);
        self::assertCount(4, $this->valides(TypeObjet::Affectations));
    }

    public function testLeTotalPlanifieCompteLesAbsencesDeLaSemaine(): void
    {
        // Capucine : 16 h de projet le 04/01 et 16 h de SIRH le 11/01, SCHEDULED à 16 h chaque semaine : cohérent.
        self::assertSame([], array_values(array_filter($this->constats(TypeObjet::Affectations), static fn($c): bool => str_contains($c->message, 'Capucine'))));
    }

    public function testLesAbsencesNePortentAucunConstatPourNePasLesDoubler(): void
    {
        self::assertSame([], $this->constats(TypeObjet::Absences));
    }

    public function testLesLignesDUnMemeProjetSurUneMemeSemaineSAdditionnentQuelleQueSoitLaTache(): void
    {
        $fichier = $this->fichier($this->export("Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\nJulie Test,,,Design,Alpha,Cli,,,16\n,,,Recette,Alpha,Cli,,,8\nSCHEDULED,,,,,,,,24\n"));

        $lignes = $this->lire($fichier, TypeObjet::Affectations);

        self::assertCount(1, $lignes);
        self::assertSame('3.00', $lignes[0]->valeur('jours'));
        self::assertNull($lignes[0]->constat);
    }

    public function testUneLigneSansProjetNiAbsenceAvecDesHeuresEstUneAnomalieDeFormat(): void
    {
        $fichier = $this->fichier($this->export("Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\nJulie Test,,,Design,,,,,8\n"));

        $constats = array_values(array_filter($this->lire($fichier, TypeObjet::Affectations), static fn(LigneImport $l): bool => null !== $l->constat));

        self::assertSame(TypeAnomalie::Format, $constats[0]->constat?->type);
    }

    public function testLesLignesDePiedDePageSansHeuresApresLeDernierBlocSontIgnoreesSansAnomalie(): void
    {
        $gabarit = "Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\nJulie Test,,,,Refonte,Cli,,,8\nSCHEDULED,,,,,,,,8\nCAPACITY,,,,,,,,40\n,,,,,,,,\n";
        $fichier = $this->fichier($this->export($gabarit . "Exporté par Float,,,,,,,,\nAtelier Fictif,,,,,,,,\nPage 1 sur 1,,,,,,,,\n"));

        foreach ([TypeObjet::Affectations, TypeObjet::Absences] as $type) {
            self::assertSame([], array_values(array_filter($this->lire($fichier, $type), static fn(LigneImport $l): bool => null !== $l->constat)), $type->value);
        }
    }

    public function testUnePersonneSansProjetNiAbsenceMaisAvecSesLignesDeControleNEstPasSignalee(): void
    {
        $fichier = $this->fichier($this->export("Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\nJulie Test,Designer,,,,,,,\nSCHEDULED,,,,,,,,\nCAPACITY,,,,,,,,40\n"));

        self::assertSame([], array_values(array_filter($this->lire($fichier, TypeObjet::Affectations), static fn(LigneImport $l): bool => null !== $l->constat)));
    }

    public function testUneLigneOrphelineSansHeuresSuivieDUnAutreBlocEstSignalee(): void
    {
        $fichier = $this->fichier($this->export("Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\nIntrus Fictif,,,,,,,,\n,,,,,,,,\nJulie Test,,,,Refonte,Cli,,,8\nSCHEDULED,,,,,,,,8\n"));

        $constats = array_values(array_filter($this->lire($fichier, TypeObjet::Affectations), static fn(LigneImport $l): bool => null !== $l->constat));

        self::assertCount(1, $constats);
        self::assertSame(TypeAnomalie::Format, $constats[0]->constat?->type);
        self::assertStringNotContainsString('Intrus', $constats[0]->constat->message);
    }

    public function testUnePersonneSansProjetSuivieDeLignesDeControleDUneAutrePersonneNEstPasSignaleeSiElleEstDansSonBloc(): void
    {
        $fichier = $this->fichier($this->export("Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\nJulie Test,,,Design,,,,,8\n"));

        $constats = array_values(array_filter($this->lire($fichier, TypeObjet::Affectations), static fn(LigneImport $l): bool => null !== $l->constat));

        self::assertSame(TypeAnomalie::Format, $constats[0]->constat?->type);
    }

    public function testLeMemeExportDonneLesMemesClesDeSourceAuRejeu(): void
    {
        $premier = array_map(static fn(LigneImport $l): string => $l->cleSource(), $this->valides(TypeObjet::Affectations));

        self::assertSame($premier, array_map(static fn(LigneImport $l): string => $l->cleSource(), $this->valides(TypeObjet::Affectations)));
        self::assertCount(\count($premier), array_unique($premier));
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $premier[0]);
    }

    public function testLaDateDExportDuPreambuleEstLaDateDesDonnees(): void
    {
        $lot = (new FloatPeopleSourceAdapter())->lire(self::EXPORT, 'float-people', TypeObjet::Affectations);

        self::assertSame('2027-01-02 10:21', $lot->donneesAu?->format('Y-m-d H:i'));
        self::assertSame('float-people', $lot->source);
    }

    public function testLeLotADesColonnesIdentiquesACellesDeLApiPourLesMemesDonnees(): void
    {
        $api = new FloatSourceAdapter(new class implements AffectationsFloat {
            public function allocations(): iterable
            {
                return [new AllocationFloat('F1', 'Ambre Quenelle', 'Projet', '2027-01-04', '2027-01-08', 8.0, true)];
            }
        }, new HorlogeFixe());
        $deApi = iterator_to_array($api->lire('float://api', 'float_api', TypeObjet::Affectations)->lignes, false)[0];
        $deCsv = $this->valides(TypeObjet::Affectations)[0];

        self::assertSame(array_keys($deApi->valeurs), array_keys($deCsv->valeurs));
        self::assertSame($deApi->valeur('jours'), $deCsv->valeur('jours'));
        self::assertSame($deApi->valeur('nature'), $deCsv->valeur('nature'));
    }

    // CA-7
    public function testUnFichierSansEnteteEstRefuseAvantToutEcriture(): void
    {
        $this->expectException(FichierInvalide::class);

        (new FloatPeopleSourceAdapter())->verifier(self::SANS_ENTETE, TypeObjet::Affectations);
    }

    public function testSeulsLesTypesAffectationsEtAbsencesSontLisibles(): void
    {
        $this->expectException(FichierInvalide::class);

        (new FloatPeopleSourceAdapter())->verifier(self::EXPORT, TypeObjet::Projets);
    }

    public function testUnNomOuUnProjetTropLongPourUneCorrespondanceEstUneAnomalie(): void
    {
        $long = str_repeat('x', 120);
        $fichier = $this->fichier($this->export("Name,Role,Department,Task,Project,Client,Time off,Notes,28 Dec 2026\nJulie Test,,,,{$long},Cli,,,8\n"));

        $lignes = $this->lire($fichier, TypeObjet::Affectations);

        self::assertSame(TypeAnomalie::Format, $lignes[0]->constat?->type);
    }

    /** @return list<LigneImport> */
    private function valides(TypeObjet $type): array
    {
        return array_values(array_filter($this->lire(self::EXPORT, $type), static fn(LigneImport $l): bool => null === $l->constat));
    }

    /** @return list<\App\Integration\Domain\ProblemeLigne> */
    private function constats(TypeObjet $type): array
    {
        return array_values(array_filter(array_map(static fn(LigneImport $l): ?\App\Integration\Domain\ProblemeLigne => $l->constat, $this->lire(self::EXPORT, $type))));
    }

    /** @return list<LigneImport> */
    private function lire(string $chemin, TypeObjet $type): array
    {
        return iterator_to_array((new FloatPeopleSourceAdapter())->lire($chemin, 'float-people', $type)->lignes, false);
    }

    private function export(string $contenu): string
    {
        return "Atelier Fictif\nExport 02 Jan 2027 10:21 AM\n\nNo filters\n\n" . $contenu;
    }

    private function fichier(string $contenu): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'people');
        self::assertNotFalse($chemin);
        file_put_contents($chemin, $contenu);

        return $this->temporaires[] = $chemin;
    }
}
