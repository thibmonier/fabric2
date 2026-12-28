<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// TASK-061 : montants du projet (coût prévu, achats), profil du collaborateur et cout_profil, selon l'ERD (coût au niveau du profil seulement).
final class SchemaMargesTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLeCoutPrevuEtLesAchatsDuProjetSontFacultatifs(): void
    {
        $base = new BaseProjets($this->connexion());
        $sans = $base->creerProjet();
        $avec = $base->creerProjet(coutPrevu: '70000.50', achats: '1500');

        self::assertNull($this->connexion()->fetchOne('SELECT cout_prevu FROM projet WHERE id = ?', [$sans]));
        self::assertNull($this->connexion()->fetchOne('SELECT achats FROM projet WHERE id = ?', [$sans]));
        self::assertSame('70000.50', $this->connexion()->fetchOne('SELECT cout_prevu FROM projet WHERE id = ?', [$avec]));
        self::assertSame('1500.00', $this->connexion()->fetchOne('SELECT achats FROM projet WHERE id = ?', [$avec]));
    }

    public function testLaTableCoutProfilPorteLeCoutAuNiveauDuProfilSeulement(): void
    {
        /** @var list<string> $colonnes */
        $colonnes = $this->connexion()->fetchFirstColumn("SELECT column_name FROM information_schema.columns WHERE table_name = 'cout_profil' ORDER BY column_name");

        self::assertSame(['cle_source', 'cout_journalier', 'id', 'profil_code', 'source_id', 'valable_du'], $colonnes);
        self::assertNotContains('collaborateur_id', $colonnes);
    }

    public function testLeProfilDuCollaborateurEstFacultatif(): void
    {
        /** @var string $nullable */
        $nullable = $this->connexion()->fetchOne("SELECT is_nullable FROM information_schema.columns WHERE table_name = 'collaborateur' AND column_name = 'profil_code'");

        self::assertSame('YES', $nullable);
    }

    public function testUnProfilALUnSeulCoutParDateDeDebut(): void
    {
        /** @var list<string> $index */
        $index = $this->connexion()->fetchFirstColumn("SELECT indexdef FROM pg_indexes WHERE tablename = 'cout_profil'");

        self::assertNotEmpty(array_filter($index, static fn(string $def): bool => str_contains($def, 'UNIQUE') && str_contains($def, '(profil_code, valable_du)')));
        self::assertNotEmpty(array_filter($index, static fn(string $def): bool => str_contains($def, 'UNIQUE') && str_contains($def, '(source_id, cle_source)')));
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
