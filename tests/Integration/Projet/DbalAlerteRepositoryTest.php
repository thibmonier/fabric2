<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Alerte;
use App\Projet\Domain\AlerteRepository;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\SeuilsRegle;
use App\Projet\Domain\SeuilsRepository;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-016 : alerte généralisée (sans échéance), unicité par projet et règle tant qu'elle est ouverte, seuils historisés (PostgreSQL réel).
final class DbalAlerteRepositoryTest extends KernelTestCase
{
    use ResetDatabase;

    private string $projet;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->base = new BaseProjets($this->connexion());
        $this->projet = $this->base->creerProjet();
    }

    public function testUneAlerteDeProjetSansEcheanceEstRelueAvecSaValeurEtSonSeuil(): void
    {
        $this->ouvrir('derive_budget', NiveauAlerte::Rouge);

        $alertes = $this->alertes()->ouvertesDuProjet($this->projet);

        self::assertCount(1, $alertes);
        self::assertNull($alertes[0]->echeanceId);
        self::assertSame('derive_budget', $alertes[0]->regle);
        self::assertSame(NiveauAlerte::Rouge, $alertes[0]->niveau);
        self::assertSame(['12.50', '10.00', 'pct', 'Atterrissage à 360.00 j.'], [$alertes[0]->valeur, $alertes[0]->seuil, $alertes[0]->unite, $alertes[0]->detail]);
    }

    public function testUneSecondeAlerteOuverteDeLaMemeRegleEstRefuseeParLaBase(): void
    {
        $this->ouvrir('derive_budget', NiveauAlerte::Orange);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->ouvrir('derive_budget', NiveauAlerte::Rouge);
    }

    public function testUneAlerteCloseLaisseOuvrirUneNouvelleAlerteDeLaMemeRegle(): void
    {
        $this->ouvrir('derive_budget', NiveauAlerte::Orange);
        $this->alertes()->clore($this->alertes()->ouvertesDuProjet($this->projet)[0]->id, new \DateTimeImmutable('2027-01-18T10:00:00+01:00'));

        self::assertSame([], $this->alertes()->ouvertesDuProjet($this->projet));
        $this->ouvrir('derive_budget', NiveauAlerte::Rouge);
        self::assertCount(1, $this->alertes()->ouvertesDuProjet($this->projet));
        self::assertSame(1, (int) $this->connexion()->fetchOne('SELECT COUNT(*) FROM alerte WHERE close_le IS NOT NULL'));
    }

    public function testActualiserChangeLeNiveauEtLaValeurSansRouvrir(): void
    {
        $this->ouvrir('derive_budget', NiveauAlerte::Orange);
        $id = $this->alertes()->ouvertesDuProjet($this->projet)[0]->id;

        $this->alertes()->actualiser($id, NiveauAlerte::Rouge, '13.00', '10.00', 'Nouveau détail.');

        $alerte = $this->alertes()->ouvertesDuProjet($this->projet)[0];
        self::assertSame([$id, NiveauAlerte::Rouge, '13.00', '10.00', 'Nouveau détail.'], [$alerte->id, $alerte->niveau, $alerte->valeur, $alerte->seuil, $alerte->detail]);
    }

    public function testLesSeuilsDuCdcSontSemesEnBase(): void
    {
        $this->semerSeuils();

        $seuils = $this->seuils()->alertes();

        self::assertEquals(new SeuilsRegle(500, 1000), $seuils->pour('derive_budget'));
        self::assertEquals(new SeuilsRegle(1400, 2800), $seuils->pour('reste_a_faire_ancien'));
        self::assertEquals(new SeuilsRegle(300, null), $seuils->pour('point_hebdo_manquant'));
        self::assertSame(5, $this->seuils()->echeanceNonFacturee()->orangeJours);
    }

    public function testLeSeuilEnVigueurEstLePlusRecentDejaValideEtLesAutresRestentEnHistorique(): void
    {
        $this->semerSeuils();
        $this->connexion()->executeStatement("INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES ('derive_budget', 'orange', 7, 'pct', '2026-06-01'), ('derive_budget', 'orange', 3, 'pct', now() + interval '1 day')");

        self::assertSame(700, $this->seuils()->alertes()->pour('derive_budget')->orange);
        self::assertSame(3, (int) $this->connexion()->fetchOne("SELECT COUNT(*) FROM seuil WHERE regle = 'derive_budget' AND niveau = 'orange'"));
    }

    private function semerSeuils(): void
    {
        $this->connexion()->executeStatement("DELETE FROM seuil");
        $this->connexion()->executeStatement("INSERT INTO seuil (regle, niveau, valeur, unite, valide_depuis) VALUES
            ('echeance_non_facturee', 'orange', 5, 'jours', '2026-01-01'), ('echeance_non_facturee', 'rouge', 15, 'jours', '2026-01-01'),
            ('derive_budget', 'orange', 5, 'pct', '2026-01-01'), ('derive_budget', 'rouge', 10, 'pct', '2026-01-01'),
            ('point_hebdo_manquant', 'orange', 3, 'jours', '2026-01-01'),
            ('reste_a_faire_ancien', 'orange', 14, 'jours', '2026-01-01'), ('reste_a_faire_ancien', 'rouge', 28, 'jours', '2026-01-01')");
    }

    private function ouvrir(string $regle, NiveauAlerte $niveau): void
    {
        $this->alertes()->ouvrir(new Alerte($this->alertes()->identifiantSuivant(), $this->projet, null, $regle, $niveau, new \DateTimeImmutable('2027-01-04T09:00:00+01:00'), '12.50', '10.00', 'pct', 'Atterrissage à 360.00 j.'));
    }

    private function alertes(): AlerteRepository
    {
        /** @var AlerteRepository */
        return self::getContainer()->get('test.' . AlerteRepository::class);
    }

    private function seuils(): SeuilsRepository
    {
        /** @var SeuilsRepository */
        return self::getContainer()->get('test.' . SeuilsRepository::class);
    }

    private function connexion(): Connection
    {
        /** @var Connection */
        return self::getContainer()->get(Connection::class);
    }
}
