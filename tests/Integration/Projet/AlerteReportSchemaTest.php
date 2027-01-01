<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-054 : l'accusé et le report d'une alerte sont cohérents en base (report et niveau ensemble, accusé complet, niveau connu).
final class AlerteReportSchemaTest extends KernelTestCase
{
    use ResetDatabase;

    private Connection $connexion;
    private string $alerte;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
        $projet = (new BaseProjets($this->connexion))->creerProjet();
        $this->alerte = (new BaseAlertes($this->connexion))->ouvrir($projet, 'derive_budget', 'orange', '2027-01-03');
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function valides(): iterable
    {
        yield 'accusée' => [['accusee_par' => 'camille-cp', 'accusee_le' => '2027-01-05 09:00:00+01']];
        yield 'reportée' => [['reportee_jusqu_au' => '2027-01-12', 'niveau_au_report' => 'orange']];
        yield 'report levé par aggravation' => [['reportee_jusqu_au' => '2027-01-12', 'niveau_au_report' => 'orange', 'report_leve_le' => '2027-01-06 09:00:00+01']];
    }

    /** @param array<string, string> $valeurs */
    #[DataProvider('valides')]
    public function testUnEtatCoherentEstEnregistre(array $valeurs): void
    {
        $this->connexion->update('alerte', $valeurs, ['id' => $this->alerte]);

        self::assertSame(1, $this->connexion->fetchOne('SELECT COUNT(*) FROM alerte WHERE id = ?', [$this->alerte]));
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function refus(): iterable
    {
        yield 'report sans niveau' => [['reportee_jusqu_au' => '2027-01-12'], 'alerte_report_chk'];
        yield 'niveau sans report' => [['niveau_au_report' => 'orange'], 'alerte_report_chk'];
        yield 'niveau de report inconnu' => [['reportee_jusqu_au' => '2027-01-12', 'niveau_au_report' => 'violet'], 'alerte_niveau_report_chk'];
        yield 'accusé sans date' => [['accusee_par' => 'camille-cp'], 'alerte_accuse_chk'];
        yield 'date d\'accusé sans auteur' => [['accusee_le' => '2027-01-05 09:00:00+01'], 'alerte_accuse_chk'];
        yield 'levée sans report' => [['report_leve_le' => '2027-01-06 09:00:00+01'], 'alerte_report_leve_chk'];
    }

    /** @param array<string, string> $valeurs */
    #[DataProvider('refus')]
    public function testLaBaseRefuseUnEtatIncoherent(array $valeurs, string $contrainte): void
    {
        $this->expectException(DriverException::class);
        $this->expectExceptionMessageMatches('/' . $contrainte . '/');

        $this->connexion->update('alerte', $valeurs, ['id' => $this->alerte]);
    }
}
