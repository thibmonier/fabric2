<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Ia\JournalAppelsIa;
use App\Projet\Infrastructure\Ia\DbalJournalAppelsIa;
use App\Projet\Infrastructure\Ia\DbalPersonnesConnues;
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
        $this->reserverEtTerminer($journal, 'camille-cp', '2026-12-29T23:59:00+01:00', 'ok');
        $this->reserverEtTerminer($journal, 'camille-cp', '2026-12-30T09:00:00+01:00', 'ok');
        $this->reserverEtTerminer($journal, 'camille-cp', '2026-12-30T10:00:00+01:00', 'echec');
        $this->reserverEtTerminer($journal, 'autre-cp', '2026-12-30T10:00:00+01:00', 'ok');

        self::assertSame(2, $journal->appelsDepuis('camille-cp', $minuit));
        self::assertSame(1, $journal->appelsDepuis('autre-cp', $minuit));
    }

    // Sécurité 4 : des réservations non terminées (appels en vol) comptent déjà, donc le vingt et unième est refusé même sans résultat.
    public function testLaReservationSArreteAuPlafondMemeSansAppelTermine(): void
    {
        $journal = $this->journal();
        $minuit = new \DateTimeImmutable('2026-12-30T00:00:00+01:00');
        $reservations = [];
        for ($i = 0; $i < 25; ++$i) {
            $reservations[] = $journal->reserver('camille-cp', new \DateTimeImmutable('2026-12-30T10:00:00+01:00'), $minuit, 20, 120);
        }

        self::assertCount(20, array_filter($reservations, static fn(?string $r): bool => null !== $r));
        self::assertSame(20, $journal->appelsDepuis('camille-cp', $minuit));
        self::assertNotNull($journal->reserver('autre-cp', new \DateTimeImmutable('2026-12-30T10:00:00+01:00'), $minuit, 20, 120));
    }

    public function testUneReservationSeTermineAvecSonResultat(): void
    {
        $journal = $this->journal();
        $reservation = $journal->reserver('camille-cp', new \DateTimeImmutable('2026-12-30T10:00:00+01:00'), new \DateTimeImmutable('2026-12-30T00:00:00+01:00'), 20, 120);
        self::assertNotNull($reservation);
        self::assertSame('en_cours', $this->connexion()->fetchOne('SELECT resultat FROM appel_ia WHERE id = :id', ['id' => $reservation]));

        $journal->terminer($reservation, 800, 'ok');

        self::assertSame([800, 'ok'], array_values($this->connexion()->fetchNumeric('SELECT duree_ms, resultat FROM appel_ia WHERE id = :id', ['id' => $reservation]) ?: []));
    }

    private function reserverEtTerminer(JournalAppelsIa $journal, string $profil, string $quand, string $resultat): void
    {
        $reservation = $journal->reserver($profil, new \DateTimeImmutable($quand), new \DateTimeImmutable('2026-12-29T00:00:00+01:00'), 100, 120);
        self::assertNotNull($reservation);
        $journal->terminer($reservation, 800, $resultat);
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
        $base = new BaseProjets($this->connexion());
        $base->ajouterTemps($base->creerProjet(), null, '2026-12-01', '1');

        $noms = (new DbalPersonnesConnues($this->connexion()))->noms();

        self::assertSame('COL1', $noms['Collaborateur 1'] ?? null);
    }

    private function journal(): JournalAppelsIa
    {
        return new DbalJournalAppelsIa($this->connexion());
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
