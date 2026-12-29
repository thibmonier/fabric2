<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Domain;

use App\Integration\Domain\TypeObjet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TypeObjetTest extends TestCase
{
    public function testChaqueTypeCommenceParLaCleSource(): void
    {
        foreach (TypeObjet::cases() as $type) {
            self::assertSame('cle_source', $type->entetes()[0], $type->value);
            self::assertGreaterThan(1, \count($type->entetes()), $type->value);
        }
    }

    public function testLesEnTetesDesTempsSontCeuxDuFormatCommun(): void
    {
        self::assertSame(
            ['cle_source', 'collaborateur', 'projet', 'lot', 'jour', 'jours', 'facturable'],
            TypeObjet::Temps->entetes(),
        );
    }

    #[DataProvider('valeursConnues')]
    public function testLeTypeSeRetrouveParSaValeur(string $valeur, ?TypeObjet $attendu): void
    {
        self::assertSame($attendu, TypeObjet::tryFrom($valeur));
    }

    /** @return iterable<string, array{string, ?TypeObjet}> */
    public static function valeursConnues(): iterable
    {
        yield 'projets' => ['projets', TypeObjet::Projets];
        yield 'inconnu' => ['factures', null];
    }

    public function testLeLibelleEstAffichable(): void
    {
        self::assertSame('Projets', TypeObjet::Projets->libelle());
        self::assertSame('Temps', TypeObjet::Temps->libelle());
    }

    // US-008 : coût par profil, coût prévu, achats et profil du collaborateur entrent par le format commun.
    public function testLesCoutsParProfilSontUnTypeDeFichier(): void
    {
        self::assertSame(['cle_source', 'profil', 'cout_journalier', 'valable_du'], TypeObjet::CoutsProfil->entetes());
        self::assertSame('Coûts par profil', TypeObjet::from('couts_profil')->libelle());
    }

    public function testSeuleUneCleSourceDeReferenceRecoitUneCorrespondance(): void
    {
        self::assertFalse(TypeObjet::CoutsProfil->estReference());
        self::assertFalse(TypeObjet::Temps->estReference());
        self::assertTrue(TypeObjet::Lots->estReference());
    }

    public function testLesNouvellesColonnesSontValideesMaisPasExigeesDansLEnTete(): void
    {
        self::assertArrayHasKey('cout_prevu', TypeObjet::Projets->champs());
        self::assertArrayHasKey('achats', TypeObjet::Projets->champs());
        self::assertArrayHasKey('profil', TypeObjet::Collaborateurs->champs());
        self::assertNotContains('cout_prevu', TypeObjet::Projets->entetes());
        self::assertNotContains('achats', TypeObjet::Projets->entetes());
        self::assertNotContains('profil', TypeObjet::Collaborateurs->entetes());
        self::assertContains('montant_contrat', TypeObjet::Projets->entetes());
        self::assertSame(['cout_prevu', 'achats'], TypeObjet::Projets->facultatives());
        self::assertSame(['profil'], TypeObjet::Collaborateurs->facultatives());
        self::assertSame([], TypeObjet::Temps->facultatives());
    }

    // US-009 : les échéances de facturation entrent par le format commun ; la date de facturation est facultative dans l'en-tête de chaque ligne mais exigée par le statut.
    public function testLesEcheancesSontUnTypeDeFichier(): void
    {
        self::assertSame(
            ['cle_source', 'projet', 'libelle', 'date_prevue', 'montant', 'statut', 'date_facturation'],
            TypeObjet::Echeances->entetes(),
        );
        self::assertSame('Échéances', TypeObjet::from('echeances')->libelle());
        self::assertFalse(TypeObjet::Echeances->estReference());
    }

    // US-010 : affectations par semaine et absences (sans motif) entrent par le format commun.
    public function testLesAffectationsEtLesAbsencesSontDesTypesDeFichier(): void
    {
        self::assertSame(['cle_source', 'collaborateur', 'projet', 'semaine', 'jours', 'nature'], TypeObjet::Affectations->entetes());
        self::assertSame(['cle_source', 'collaborateur', 'semaine', 'jours'], TypeObjet::Absences->entetes());
        self::assertSame('Affectations', TypeObjet::from('affectations')->libelle());
        self::assertSame('Absences', TypeObjet::from('absences')->libelle());
        self::assertFalse(TypeObjet::Affectations->estReference());
        self::assertFalse(TypeObjet::Absences->estReference());
    }
}
