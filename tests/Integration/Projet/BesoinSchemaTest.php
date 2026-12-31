<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-047 : la table `besoin` porte les invariants du besoin (0,5 à 5 jours par pas de 0,5, fin après début, certitude ferme ou probable).
final class BesoinSchemaTest extends KernelTestCase
{
    use ResetDatabase;

    private Connection $connexion;
    private string $projet;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->projet = (new BaseProjets($this->connexion))->creerProjet();
    }

    public function testUnBesoinValideEstEnregistre(): void
    {
        $this->inserer(['jours_par_semaine' => '3.5']);

        self::assertSame(1, $this->connexion->fetchOne('SELECT COUNT(*) FROM besoin'));
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function refus(): iterable
    {
        yield 'moins de 0,5 jour' => [['jours_par_semaine' => '0'], 'besoin_jours_chk'];
        yield 'plus de 5 jours' => [['jours_par_semaine' => '5.5'], 'besoin_jours_chk'];
        yield 'hors du pas de 0,5' => [['jours_par_semaine' => '2.3'], 'besoin_jours_chk'];
        yield 'fin avant le début' => [['du' => '2027-02-01', 'au' => '2027-01-31'], 'besoin_periode_chk'];
        yield 'certitude inconnue' => [['certitude' => 'peut-etre'], 'besoin_certitude_chk'];
        yield 'profil vide' => [['profil_code' => ''], 'besoin_profil_chk'];
    }

    /** @param array<string, string> $valeurs */
    #[DataProvider('refus')]
    public function testLaBaseRefuseUnBesoinIncoherent(array $valeurs, string $contrainte): void
    {
        $this->expectException(DriverException::class);
        $this->expectExceptionMessageMatches('/' . $contrainte . '/');

        $this->inserer($valeurs);
    }

    public function testLesBesoinsDUnProjetSupprimeNeSontPasOrphelins(): void
    {
        $this->inserer([]);
        $this->expectException(DriverException::class);
        $this->expectExceptionMessageMatches('/besoin_projet_fk/');

        $this->connexion->delete('projet', ['id' => $this->projet]);
    }

    /** @param array<string, string> $valeurs */
    private function inserer(array $valeurs): void
    {
        $this->connexion->insert('besoin', $valeurs + [
            'id' => Uuid::v7()->toRfc4122(),
            'projet_id' => $this->projet,
            'profil_code' => 'dev_back',
            'jours_par_semaine' => '3',
            'du' => '2027-01-18',
            'au' => '2027-02-12',
            'certitude' => 'ferme',
            'declare_par' => 'camille-cp',
            'declare_le' => '2027-01-04T09:00:00+01:00',
        ]);
    }
}
