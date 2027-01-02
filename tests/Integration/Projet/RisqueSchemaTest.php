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

// US-060 : la table `risque` porte les invariants du risque (gravité, statut, champs non vides, clôture datée).
final class RisqueSchemaTest extends KernelTestCase
{
    use ResetDatabase;

    private Connection $connexion;
    private string $projet;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->projet = (new BaseProjets($this->connexion))->creerProjet();
    }

    public function testUnRisqueValideEstEnregistre(): void
    {
        $this->inserer([]);
        $this->inserer(['statut' => 'clos', 'clos_le' => '2027-01-05T09:00:00+01:00', 'gravite' => 'elevee']);

        self::assertSame(2, $this->connexion->fetchOne('SELECT COUNT(*) FROM risque'));
    }

    /** @return iterable<string, array{array<string, string>, string}> */
    public static function refus(): iterable
    {
        yield 'gravité inconnue' => [['gravite' => 'critique'], 'risque_gravite_chk'];
        yield 'statut inconnu' => [['statut' => 'archive'], 'risque_statut_chk'];
        yield 'libellé vide' => [['libelle' => ''], 'risque_champs_chk'];
        yield 'action vide' => [['action' => ''], 'risque_champs_chk'];
        yield 'responsable vide' => [['responsable' => ''], 'risque_champs_chk'];
        yield 'risque clos sans date de clôture' => [['statut' => 'clos'], 'risque_cloture_chk'];
        yield 'risque ouvert avec une date de clôture' => [['clos_le' => '2027-01-05T09:00:00+01:00'], 'risque_cloture_chk'];
    }

    /** @param array<string, string> $valeurs */
    #[DataProvider('refus')]
    public function testLaBaseRefuseUnRisqueIncoherent(array $valeurs, string $contrainte): void
    {
        $this->expectException(DriverException::class);
        $this->expectExceptionMessageMatches('/' . $contrainte . '/');

        $this->inserer($valeurs);
    }

    public function testLesRisquesDUnProjetSupprimeNeSontPasOrphelins(): void
    {
        $this->inserer([]);
        $this->expectException(DriverException::class);
        $this->expectExceptionMessageMatches('/risque_projet_fk/');

        $this->connexion->delete('projet', ['id' => $this->projet]);
    }

    /** @param array<string, string> $valeurs */
    private function inserer(array $valeurs): void
    {
        $this->connexion->insert('risque', $valeurs + [
            'id' => Uuid::v7()->toRfc4122(),
            'projet_id' => $this->projet,
            'libelle' => 'Dépendance à un prestataire',
            'gravite' => 'moyenne',
            'action' => 'Sécuriser un second prestataire',
            'responsable' => 'Camille',
            'echeance' => '2027-01-29',
            'statut' => 'ouvert',
            'cree_par' => 'camille-cp',
            'cree_le' => '2027-01-04T09:00:00+01:00',
        ]);
    }
}
