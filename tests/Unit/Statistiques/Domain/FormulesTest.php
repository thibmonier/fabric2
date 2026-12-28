<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Domain;

use App\Statistiques\Domain\Atterrissage;
use App\Statistiques\Domain\Avancement;
use App\Statistiques\Domain\Derive;
use App\Statistiques\Domain\Quantite;
use PHPUnit\Framework\TestCase;

// Formules du CDC §10 (NFR-020) : une classe par indicateur, pures, sans division par zéro.
final class FormulesTest extends TestCase
{
    public function testLAtterrissageEstLeConsommePlusLeResteAFaire(): void
    {
        $atterrissage = Atterrissage::calculer(Quantite::depuis('98'), Quantite::depuis('44.5'));

        self::assertSame('142.50', $atterrissage?->enTexte());
        self::assertSame('consomme + reste_a_faire', Atterrissage::FORMULE);
    }

    public function testAvecUnResteAFaireNulLAtterrissageEstLeConsomme(): void
    {
        self::assertSame('98.00', Atterrissage::calculer(Quantite::depuis('98'), Quantite::zero())?->enTexte());
    }

    public function testSansResteAFaireSaisiLAtterrissageNEstPasCalcule(): void
    {
        self::assertNull(Atterrissage::calculer(Quantite::depuis('98'), null));
    }

    public function testLaDeriveEstLAtterrissageMoinsLeBudgetRevise(): void
    {
        $derive = Derive::jours(Quantite::depuis('142.5'), Quantite::depuis('135'));

        self::assertSame('7.50', $derive?->enTexte());
        self::assertSame('5.56', Derive::pourcentage(Quantite::depuis('142.5'), Quantite::depuis('135')));
        self::assertSame('atterrissage - budget_revise', Derive::FORMULE);
    }

    public function testUneDeriveNegativeEstUneAvance(): void
    {
        self::assertSame('-35.00', Derive::jours(Quantite::depuis('100'), Quantite::depuis('135'))?->enTexte());
        self::assertSame('-25.93', Derive::pourcentage(Quantite::depuis('100'), Quantite::depuis('135')));
    }

    public function testSansAtterrissageLaDeriveNEstPasCalculee(): void
    {
        self::assertNull(Derive::jours(null, Quantite::depuis('135')));
        self::assertNull(Derive::pourcentage(null, Quantite::depuis('135')));
    }

    public function testSansBudgetReviseLaDeriveNEstPasCalculee(): void
    {
        self::assertNull(Derive::jours(Quantite::depuis('142.5'), null));
        self::assertNull(Derive::pourcentage(Quantite::depuis('142.5'), null));
    }

    public function testUnBudgetReviseNulDonneUneDeriveEnJoursMaisSansPourcentage(): void
    {
        self::assertSame('10.00', Derive::jours(Quantite::depuis('10'), Quantite::zero())?->enTexte());
        self::assertNull(Derive::pourcentage(Quantite::depuis('10'), Quantite::zero()));
    }

    public function testLAvancementEstLeConsommeSurLAtterrissage(): void
    {
        self::assertSame('68.77', Avancement::pourcentage(Quantite::depuis('98'), Quantite::depuis('142.5')));
        self::assertSame('consomme / atterrissage', Avancement::FORMULE);
    }

    public function testSansAtterrissageLAvancementNEstPasCalcule(): void
    {
        self::assertNull(Avancement::pourcentage(Quantite::depuis('98'), null));
    }

    public function testUnProjetSansTempsNiResteAFaireAUnAvancementNulSansDivisionParZero(): void
    {
        self::assertSame('0.00', Avancement::pourcentage(Quantite::zero(), Quantite::zero()));
    }

    public function testUnProjetSansTempsAvecResteAFaireAUnAvancementNul(): void
    {
        self::assertSame('0.00', Avancement::pourcentage(Quantite::zero(), Quantite::depuis('20')));
    }

    public function testUnProjetTermineEstAvance100Pourcent(): void
    {
        self::assertSame('100.00', Avancement::pourcentage(Quantite::depuis('80'), Quantite::depuis('80')));
    }
}
