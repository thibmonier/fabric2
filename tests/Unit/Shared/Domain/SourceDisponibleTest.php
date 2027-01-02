<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Domain;

use App\Shared\Domain\RaisonIndisponibilite;
use App\Shared\Domain\SourceDisponible;
use App\Tests\Support\Integration\HorlogeFixe;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-068, FR-055 : une source est indisponible si son dernier import a échoué ou si rien n'est arrivé depuis plus de 48 heures ouvrées (week-ends exclus, heure de Paris).
final class SourceDisponibleTest extends TestCase
{
    /** @return iterable<string, array{string, string, bool}> dernière valeur, maintenant, indisponible ? */
    public static function bornes(): iterable
    {
        yield '47 h 59 ouvrées' => ['2027-01-11 10:00', '2027-01-13 09:59', false];
        yield '48 h pile : pas encore au-delà' => ['2027-01-11 10:00', '2027-01-13 10:00', false];
        yield '48 h 01' => ['2027-01-11 10:00', '2027-01-13 10:01', true];
        yield 'le week-end ne compte pas : vendredi soir, lundi soir' => ['2027-01-15 18:00', '2027-01-18 18:00', false];
        yield 'mardi soir, 48 h ouvrées pile' => ['2027-01-15 18:00', '2027-01-19 18:00', false];
        yield 'mardi soir, 48 h 01 ouvrées' => ['2027-01-15 18:00', '2027-01-19 18:01', true];
        yield 'dernière valeur un samedi, lundi entier écoulé' => ['2027-01-16 10:00', '2027-01-19 00:00', false];
        yield 'une semaine sans import' => ['2027-01-11 06:00', '2027-01-18 06:00', true];
        yield 'horloge en retard sur la valeur : 0 h' => ['2027-01-13 10:00', '2027-01-12 10:00', false];
    }

    #[DataProvider('bornes')]
    public function testLeSeuilDeQuaranteHuitHeuresOuvreesAuxBornes(string $derniere, string $maintenant, bool $indisponible): void
    {
        $raison = $this->regle($maintenant)->raison(new \DateTimeImmutable($derniere . ' Europe/Paris'), false);

        self::assertSame($indisponible ? RaisonIndisponibilite::AucunImportRecent : null, $raison);
    }

    public function testUnDernierImportEnEchecRendLaSourceIndisponibleMemeAvecUneValeurRecente(): void
    {
        $raison = $this->regle('2027-01-13 10:00')->raison(new \DateTimeImmutable('2027-01-13 06:00 Europe/Paris'), true);

        self::assertSame(RaisonIndisponibilite::ImportEnEchec, $raison);
    }

    public function testUnEchecSansAucuneValeurResteUnEchec(): void
    {
        self::assertSame(RaisonIndisponibilite::ImportEnEchec, $this->regle('2027-01-13 10:00')->raison(null, true));
    }

    public function testUneSourceQuiNAJamaisLivreNEstPasIndisponibleMaisSansDonnee(): void
    {
        self::assertSame(RaisonIndisponibilite::AucuneDonnee, $this->regle('2027-01-13 10:00')->raison(null, false));
    }

    public function testLeSeuilSeLitDansLeReglage(): void
    {
        $regle = new SourceDisponible(new HorlogeFixe(new \DateTimeImmutable('2027-01-12 11:00 Europe/Paris')), 24.0);

        self::assertSame(RaisonIndisponibilite::AucunImportRecent, $regle->raison(new \DateTimeImmutable('2027-01-11 10:00 Europe/Paris'), false));
    }

    public function testLesRaisonsOntUnCodeStableEtUnLibelleFrancais(): void
    {
        self::assertSame('import_en_echec', RaisonIndisponibilite::ImportEnEchec->value);
        self::assertSame('aucun_import_recent', RaisonIndisponibilite::AucunImportRecent->value);
        self::assertSame('aucune_donnee', RaisonIndisponibilite::AucuneDonnee->value);
        self::assertSame('le dernier import a échoué', RaisonIndisponibilite::ImportEnEchec->libelle());
        self::assertSame('aucun import depuis 48 heures ouvrées', RaisonIndisponibilite::AucunImportRecent->libelle());
    }

    private function regle(string $maintenant): SourceDisponible
    {
        return new SourceDisponible(new HorlogeFixe(new \DateTimeImmutable($maintenant . ' Europe/Paris')));
    }
}
