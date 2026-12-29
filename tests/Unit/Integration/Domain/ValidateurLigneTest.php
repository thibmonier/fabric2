<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Domain;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\TypeAnomalie;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidateurLigneTest extends TestCase
{
    private const array TEMPS = [
        'cle_source' => 'T-1', 'collaborateur' => 'C001', 'projet' => 'P001', 'lot' => 'L001',
        'jour' => '2026-03-02', 'jours' => '1', 'facturable' => 'oui',
    ];

    private const array ECHEANCE = [
        'cle_source' => 'E-1', 'projet' => 'P1', 'libelle' => 'Revue trimestrielle', 'date_prevue' => '2027-01-10',
        'montant' => '14400', 'statut' => 'a_facturer', 'date_facturation' => '',
    ];

    private const array AFFECTATION = ['cle_source' => 'A-1', 'collaborateur' => 'C1', 'projet' => 'P1', 'semaine' => '2027-01-18', 'jours' => '5', 'nature' => 'ferme'];
    private const array ABSENCE = ['cle_source' => 'AB-1', 'collaborateur' => 'C1', 'semaine' => '2027-01-18', 'jours' => '5'];

    public function testUneLigneValideNeProduitAucuneAnomalie(): void
    {
        self::assertNull($this->verifier(TypeObjet::Temps, self::TEMPS));
    }

    public function testUnLotEstFacultatifPourUnTemps(): void
    {
        self::assertNull($this->verifier(TypeObjet::Temps, ['lot' => ''] + self::TEMPS));
    }

    public function testDesJoursNegatifsDonnentUneAnomalieDeValeurNumeroteeSurLaLigne(): void
    {
        $probleme = $this->verifier(TypeObjet::Temps, ['jours' => '-1'] + self::TEMPS, 7);

        self::assertNotNull($probleme);
        self::assertSame(TypeAnomalie::Valeur, $probleme->type);
        self::assertSame(7, $probleme->ligne);
        self::assertSame('Colonne « jours » : Le nombre de jours ne peut pas être négatif.', $probleme->message);
    }

    #[DataProvider('anomaliesDeFormat')]
    public function testUneCelluleMalFormeeDonneUneAnomalieDeFormat(TypeObjet $type, string $champ, string $valeur): void
    {
        $probleme = $this->verifier($type, [$champ => $valeur] + $this->valide($type));

        self::assertNotNull($probleme);
        self::assertSame(TypeAnomalie::Format, $probleme->type);
        self::assertStringContainsString(\sprintf('« %s »', $champ), $probleme->message);
    }

    /** @return iterable<string, array{TypeObjet, string, string}> */
    public static function anomaliesDeFormat(): iterable
    {
        yield 'clé absente' => [TypeObjet::Clients, 'cle_source', ''];
        yield 'nom absent' => [TypeObjet::Clients, 'nom', '  '];
        yield 'jours non numériques' => [TypeObjet::Temps, 'jours', 'beaucoup'];
        yield 'virgule décimale' => [TypeObjet::Temps, 'jours', '0,5'];
        yield 'date au mauvais format' => [TypeObjet::Temps, 'jour', '02/03/2026'];
        yield 'date inexistante' => [TypeObjet::Temps, 'jour', '2026-02-30'];
        yield 'jours absents' => [TypeObjet::Temps, 'jours', ''];
        yield 'semaine absente' => [TypeObjet::Affectations, 'semaine', ''];
        yield 'collaborateur d\'absence absent' => [TypeObjet::Absences, 'collaborateur', ''];
        yield 'montant mal formé' => [TypeObjet::Projets, 'montant_contrat', '12 000'];
        yield 'date de début mal formée' => [TypeObjet::Projets, 'debut', 'demain'];
        yield 'coût prévu mal formé' => [TypeObjet::Projets, 'cout_prevu', '70 000'];
        yield 'achats mal formés' => [TypeObjet::Projets, 'achats', 'beaucoup'];
        yield 'coût journalier absent' => [TypeObjet::CoutsProfil, 'cout_journalier', ''];
        yield 'coût journalier mal formé' => [TypeObjet::CoutsProfil, 'cout_journalier', '4,80'];
        yield 'profil absent' => [TypeObjet::CoutsProfil, 'profil', ''];
        yield 'début de validité absent' => [TypeObjet::CoutsProfil, 'valable_du', ''];
        yield 'début de validité mal formé' => [TypeObjet::CoutsProfil, 'valable_du', '1er janvier'];
    }

    #[DataProvider('anomaliesDeValeur')]
    public function testUneValeurHorsBornesDonneUneAnomalieDeValeur(TypeObjet $type, string $champ, string $valeur): void
    {
        $probleme = $this->verifier($type, [$champ => $valeur] + $this->valide($type));

        self::assertNotNull($probleme);
        self::assertSame(TypeAnomalie::Valeur, $probleme->type);
    }

    /** @return iterable<string, array{TypeObjet, string, string}> */
    public static function anomaliesDeValeur(): iterable
    {
        yield 'type de projet inconnu' => [TypeObjet::Projets, 'type', 'abonnement'];
        yield 'booléen inconnu' => [TypeObjet::Temps, 'facturable', 'peut-être'];
        yield 'montant négatif' => [TypeObjet::Projets, 'montant_contrat', '-5'];
        yield 'coût prévu négatif' => [TypeObjet::Projets, 'cout_prevu', '-5'];
        yield 'achats négatifs' => [TypeObjet::Projets, 'achats', '-5'];
        yield 'coût journalier négatif' => [TypeObjet::CoutsProfil, 'cout_journalier', '-480'];
        yield 'profil trop long' => [TypeObjet::Collaborateurs, 'profil', str_repeat('a', 201)];
        yield 'capacité négative' => [TypeObjet::Collaborateurs, 'capacite_hebdo_jours', '-5'];
        yield 'budget trop grand' => [TypeObjet::Lots, 'budget_jours', '1000000'];
        yield 'texte trop long' => [TypeObjet::Clients, 'nom', str_repeat('a', 201)];
        yield 'statut d\'échéance inconnu' => [TypeObjet::Echeances, 'statut', 'payee'];
        yield 'montant d\'échéance négatif' => [TypeObjet::Echeances, 'montant', '-100'];
        yield 'nature d\'affectation inconnue' => [TypeObjet::Affectations, 'nature', 'probable'];
        yield 'jours d\'affectation négatifs' => [TypeObjet::Affectations, 'jours', '-1'];
        yield 'jours d\'absence négatifs' => [TypeObjet::Absences, 'jours', '-1'];
        yield 'semaine d\'affectation qui n\'est pas un lundi' => [TypeObjet::Affectations, 'semaine', '2027-01-20'];
        yield 'semaine d\'absence qui n\'est pas un lundi' => [TypeObjet::Absences, 'semaine', '2027-01-24'];
    }

    // US-009 CA-5 : une échéance encaissée (ou facturée) sans date de facturation est incohérente, la ligne est écartée.
    #[DataProvider('statutsFactures')]
    public function testUneEcheanceFactureeSansDateDeFacturationEstUneAnomalieDeValeur(string $statut): void
    {
        $probleme = $this->verifier(TypeObjet::Echeances, ['statut' => $statut, 'date_facturation' => ''] + self::ECHEANCE, 4);

        self::assertNotNull($probleme);
        self::assertSame(TypeAnomalie::Valeur, $probleme->type);
        self::assertSame(4, $probleme->ligne);
        self::assertStringContainsString('« date_facturation »', $probleme->message);
    }

    /** @return iterable<string, array{string}> */
    public static function statutsFactures(): iterable
    {
        yield 'encaissée' => ['encaissee'];
        yield 'facturée' => ['facturee'];
    }

    public function testUneAbsenceNePorteAucunMotif(): void
    {
        self::assertSame(['cle_source', 'collaborateur', 'semaine', 'jours'], TypeObjet::Absences->entetes());
        self::assertNull($this->verifier(TypeObjet::Absences, ['motif' => 'maladie'] + self::ABSENCE), 'Une colonne en plus est ignorée, jamais lue.');
        self::assertNull($this->verifier(TypeObjet::Affectations, ['nature' => 'provisoire'] + self::AFFECTATION));
    }

    public function testUneEcheanceFactureeAvecSaDateEstValideEtUneEcheanceAFacturerSansDateAussi(): void
    {
        self::assertNull($this->verifier(TypeObjet::Echeances, ['statut' => 'encaissee', 'date_facturation' => '2026-12-10'] + self::ECHEANCE));
        self::assertNull($this->verifier(TypeObjet::Echeances, ['statut' => 'prevue', 'date_facturation' => ''] + self::ECHEANCE));
    }

    public function testUneCelluleFacultativeVideEstAcceptee(): void
    {
        self::assertNull($this->verifier(TypeObjet::Projets, ['montant_contrat' => '', 'debut' => '', 'fin_prevue' => ''] + $this->valide(TypeObjet::Projets)));
    }

    public function testLesColonnesDeUs008SontFacultativesEtAbsentesAcceptees(): void
    {
        self::assertNull($this->verifier(TypeObjet::Projets, ['cout_prevu' => '', 'achats' => ''] + $this->valide(TypeObjet::Projets)));
        self::assertNull($this->verifier(TypeObjet::Projets, ['cout_prevu' => '70000.50', 'achats' => '1500'] + $this->valide(TypeObjet::Projets)));
        self::assertNull($this->verifier(TypeObjet::Collaborateurs, ['profil' => ''] + $this->valide(TypeObjet::Collaborateurs)));
        self::assertNull($this->verifier(TypeObjet::Collaborateurs, ['profil' => 'dev'] + $this->valide(TypeObjet::Collaborateurs)));
    }

    public function testUnTexteDe200CaracteresEstAccepte(): void
    {
        self::assertNull($this->verifier(TypeObjet::Clients, ['nom' => str_repeat('é', 200)] + $this->valide(TypeObjet::Clients)));
    }

    public function testSeuleLaPremiereAnomalieDeLaLigneEstRetenue(): void
    {
        $probleme = $this->verifier(TypeObjet::Temps, ['jour' => 'x', 'jours' => '-1'] + self::TEMPS);

        self::assertNotNull($probleme);
        self::assertStringContainsString('« jour »', $probleme->message);
    }

    /** @param array<string, string> $valeurs */
    private function verifier(TypeObjet $type, array $valeurs, int $numero = 2): ?\App\Integration\Domain\ProblemeLigne
    {
        return (new ValidateurLigne())->verifier($type, new LigneImport($numero, $valeurs));
    }

    /** @return array<string, string> */
    private function valide(TypeObjet $type): array
    {
        return match ($type) {
            TypeObjet::Clients => ['cle_source' => 'K1', 'nom' => 'Client Alpha'],
            TypeObjet::Collaborateurs => ['cle_source' => 'C1', 'code' => 'C001', 'nom_affiche' => 'Collaborateur 001', 'facturable' => 'oui', 'capacite_hebdo_jours' => '5'],
            TypeObjet::Projets => ['cle_source' => 'P1', 'code' => 'P001', 'nom' => 'Projet', 'client' => 'K1', 'type' => 'forfait', 'chef_projet' => 'camille-cp', 'montant_contrat' => '100000.50', 'debut' => '2026-01-05', 'fin_prevue' => '2026-12-18'],
            TypeObjet::Lots => ['cle_source' => 'L1', 'projet' => 'P1', 'libelle' => 'Lot', 'budget_jours' => '120'],
            TypeObjet::Temps => self::TEMPS,
            TypeObjet::CoutsProfil => ['cle_source' => 'CP1', 'profil' => 'dev', 'cout_journalier' => '480', 'valable_du' => '2026-01-01'],
            TypeObjet::Echeances => self::ECHEANCE,
            TypeObjet::Affectations => self::AFFECTATION,
            TypeObjet::Absences => self::ABSENCE,
        };
    }
}
