<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// TASK-049 : reste_a_faire (ajout seul), budget révisé du projet et fait_quotidien_projet (ADR-003), selon l'ERD.
final class SchemaFaitsTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->base = new BaseProjets($this->connexion());
    }

    public function testLeBudgetRevisePeutEtreAbsentOuRenseigne(): void
    {
        $sans = $this->base->creerProjet();
        $avec = $this->base->creerProjet(budgetJoursRevise: '135.00');

        self::assertNull($this->connexion()->fetchOne('SELECT budget_jours_revise FROM projet WHERE id = ?', [$sans]));
        self::assertSame('135.00', $this->connexion()->fetchOne('SELECT budget_jours_revise FROM projet WHERE id = ?', [$avec]));
    }

    public function testLesIndexEtClesDeLERDExistent(): void
    {
        /** @var array<string, string> $index */
        $index = $this->connexion()->fetchAllKeyValue("SELECT indexname, indexdef FROM pg_indexes WHERE tablename IN ('reste_a_faire', 'fait_quotidien_projet')");

        self::assertStringContainsString('(lot_id, saisi_le DESC)', $index['reste_a_faire_lot_saisi_idx'] ?? '');
        self::assertStringContainsString('(lot_id, profil_code, saisi_le DESC)', $index['reste_a_faire_lot_profil_saisi_idx'] ?? '', 'US-063 : dernière saisie par (lot, profil).');
        self::assertStringContainsString('(projet_id, jour)', $index['fait_quotidien_projet_pkey'] ?? '');
        self::assertStringContainsString('(jour)', $index['fait_quotidien_projet_jour_idx'] ?? '');
    }

    public function testLesReferencesSontDesClesEtrangeres(): void
    {
        $cles = $this->connexion()->fetchFirstColumn("SELECT conrelid::regclass || '->' || confrelid::regclass FROM pg_constraint WHERE contype = 'f'");

        self::assertContains('reste_a_faire->lot', $cles);
        self::assertContains('fait_quotidien_projet->projet', $cles);
    }

    public function testUnResteAFaireNegatifEstRefuse(): void
    {
        $lot = $this->base->creerLot($this->base->creerProjet(), '10');

        $this->expectException(DriverException::class);

        $this->base->ajouterResteAFaire($lot, '-1');
    }

    public function testUnResteAFaireNulEstAccepte(): void
    {
        $lot = $this->base->creerLot($this->base->creerProjet(), '10');

        $this->base->ajouterResteAFaire($lot, '0');

        self::assertSame(1, $this->connexion()->fetchOne('SELECT COUNT(*) FROM reste_a_faire'));
    }

    public function testLHistoriqueDesRestesAFaireEstEnAjoutSeul(): void
    {
        $lot = $this->base->creerLot($this->base->creerProjet(), '10');
        $this->base->ajouterResteAFaire($lot, '5');

        try {
            $this->connexion()->executeStatement("UPDATE reste_a_faire SET jours = '9'");
            self::fail('Un reste à faire saisi ne se modifie pas.');
        } catch (DriverException) {
            self::assertSame('5.00', $this->connexion()->fetchOne('SELECT jours FROM reste_a_faire'));
        }
        $this->expectException(DriverException::class);

        $this->connexion()->executeStatement('DELETE FROM reste_a_faire');
    }

    public function testUnFaitQuotidienEstUniqueParProjetEtParJour(): void
    {
        $projet = $this->base->creerProjet();
        $this->connexion()->insert('fait_quotidien_projet', ['projet_id' => $projet, 'jour' => '2026-12-28', 'consomme_jours' => '98.00', 'raf_jours' => '44.50', 'statut_calcule' => 'complet']);

        $this->expectException(DriverException::class);

        $this->connexion()->insert('fait_quotidien_projet', ['projet_id' => $projet, 'jour' => '2026-12-28', 'consomme_jours' => '1.00', 'raf_jours' => null, 'statut_calcule' => 'raf_incomplet']);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
