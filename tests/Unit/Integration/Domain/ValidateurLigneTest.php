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
        yield 'montant mal formé' => [TypeObjet::Projets, 'montant_contrat', '12 000'];
        yield 'date de début mal formée' => [TypeObjet::Projets, 'debut', 'demain'];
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
        yield 'capacité négative' => [TypeObjet::Collaborateurs, 'capacite_hebdo_jours', '-5'];
        yield 'budget trop grand' => [TypeObjet::Lots, 'budget_jours', '1000000'];
        yield 'texte trop long' => [TypeObjet::Clients, 'nom', str_repeat('a', 201)];
    }

    public function testUneCelluleFacultativeVideEstAcceptee(): void
    {
        self::assertNull($this->verifier(TypeObjet::Projets, ['montant_contrat' => '', 'debut' => '', 'fin_prevue' => ''] + $this->valide(TypeObjet::Projets)));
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
        };
    }
}
