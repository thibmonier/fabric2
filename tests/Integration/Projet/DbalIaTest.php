<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Ia\JournalAppelsIa;
use App\Projet\Domain\Ia\PersonnesConnues;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-025 : journal appel_ia (sans contenu, plafond du jour par profil) et personnes connues, sur PostgreSQL réel.
final class DbalIaTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLeJournalCompteLesAppelsDuProfilDepuisLeDebutDuJour(): void
    {
        $journal = $this->journal();
        $minuit = new \DateTimeImmutable('2026-12-30T00:00:00+01:00');
        $journal->enregistrer('camille-cp', new \DateTimeImmutable('2026-12-29T23:59:00+01:00'), 120, 800, 'ok');
        $journal->enregistrer('camille-cp', new \DateTimeImmutable('2026-12-30T09:00:00+01:00'), 120, 800, 'ok');
        $journal->enregistrer('camille-cp', new \DateTimeImmutable('2026-12-30T10:00:00+01:00'), 120, 0, 'echec');
        $journal->enregistrer('autre-cp', new \DateTimeImmutable('2026-12-30T10:00:00+01:00'), 120, 800, 'ok');

        self::assertSame(2, $journal->appelsDepuis('camille-cp', $minuit));
        self::assertSame(1, $journal->appelsDepuis('autre-cp', $minuit));
    }

    public function testLaTableNeContientAucuneColonneDeTexteLibre(): void
    {
        $colonnes = $this->connexion()->createSchemaManager()->introspectTable('appel_ia')->getColumns();
        $noms = array_map(static fn($c): string => $c->getObjectName()->toString(), $colonnes);

        sort($noms);
        self::assertSame(['appele_le', 'duree_ms', 'id', 'profil', 'resultat', 'taille_entree'], $noms);
    }

    public function testLesPersonnesConnuesSontLesCollaborateursParNomAffiche(): void
    {
        (new BaseProjets($this->connexion()))->creerProjet();
        (new BaseProjets($this->connexion()))->ajouterTemps((new BaseProjets($this->connexion()))->creerProjet(), null, '2026-12-01', '1');

        $noms = self::getContainer()->get(PersonnesConnues::class)->noms();

        self::assertSame('COL1', $noms['Collaborateur 1'] ?? null);
    }

    private function journal(): JournalAppelsIa
    {
        return self::getContainer()->get(JournalAppelsIa::class);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
