<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-056 : la table `controle_alertes` porte les invariants d'un contrôle (résultat connu, compteurs positifs, fin après début).
final class ControleAlertesSchemaTest extends KernelTestCase
{
    use ResetDatabase;

    private Connection $connexion;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
    }

    public function testUnControleValideEstEnregistre(): void
    {
        $this->inserer([]);

        self::assertSame(1, $this->connexion->fetchOne('SELECT COUNT(*) FROM controle_alertes'));
    }

    /** @return iterable<string, array{array<string, int|string>, string}> */
    public static function refus(): iterable
    {
        yield 'résultat inconnu' => [['resultat' => 'bizarre'], 'controle_alertes_resultat_chk'];
        yield 'projets négatifs' => [['projets_evalues' => -1], 'controle_alertes_compteurs_chk'];
        yield 'échecs négatifs' => [['echecs' => -1], 'controle_alertes_compteurs_chk'];
        yield 'fin avant le début' => [['termine_le' => '2026-12-16 09:00:00+01'], 'controle_alertes_periode_chk'];
    }

    /** @param array<string, int|string> $valeurs */
    #[DataProvider('refus')]
    public function testLaBaseRefuseUnControleIncoherent(array $valeurs, string $contrainte): void
    {
        $this->expectException(DriverException::class);
        $this->expectExceptionMessageMatches('/' . $contrainte . '/');

        $this->inserer($valeurs);
    }

    /** @param array<string, int|string> $valeurs */
    private function inserer(array $valeurs): void
    {
        $this->connexion->insert('controle_alertes', $valeurs + [
            'id' => Uuid::v7()->toRfc4122(),
            'demarre_le' => '2026-12-16 10:00:00+01',
            'termine_le' => '2026-12-16 10:00:05+01',
            'projets_evalues' => 12,
            'echecs' => 0,
            'resultat' => 'reussi',
        ]);
    }
}
