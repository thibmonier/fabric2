<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Besoin\BesoinsDuProjetHandler;
use App\Projet\Application\Besoin\DeclarerBesoin;
use App\Projet\Application\Besoin\DeclarerBesoinHandler;
use App\Projet\Application\Besoin\EtatCouverture;
use App\Projet\Application\Besoin\SupprimerBesoin;
use App\Projet\Application\Besoin\SupprimerBesoinHandler;
use App\Projet\Domain\BesoinInconnu;
use App\Projet\Domain\ChampsInvalides;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\BesoinsDeclaresEnMemoire;
use App\Tests\Support\Projet\EcheancesEnMemoire;
use App\Tests\Support\Statistiques\BesoinsEnMemoire;
use App\Tests\Support\Statistiques\RessourcesEnMemoire;
use PHPUnit\Framework\TestCase;

// US-047 : déclaration (CA-1), saisie incomplète (CA-2), suppression, et besoin non couvert du projet (CA-3).
final class BesoinHandlersTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';
    private const string AUTRE = '0194f1c2-0001-7000-8000-000000000002';

    private BesoinsDeclaresEnMemoire $base;
    private BesoinsEnMemoire $couvertures;
    private HorlogeFixe $horloge;

    protected function setUp(): void
    {
        $this->base = new BesoinsDeclaresEnMemoire();
        $this->couvertures = new BesoinsEnMemoire();
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2026-12-28T10:00:00+01:00'));
    }

    public function testUnBesoinCompletEstEnregistreAvecSonAuteurEtLHeure(): void
    {
        $besoin = $this->declarer(new DeclarerBesoin(self::PROJET, 'dev_back', '3,5', '18/01/2027', '12/02/2027', 'ferme', 'camille-cp'));

        self::assertSame('3.5', $besoin->joursParSemaine);
        self::assertSame('camille-cp', $besoin->declarePar);
        self::assertEquals($this->horloge->instant, $besoin->declareLe);
        self::assertSame([$besoin->id => $besoin], $this->base->besoins);
    }

    public function testUnProfilHorsDeLaListeEstRefuseEtRienNEstEnregistre(): void
    {
        try {
            $this->declarer(new DeclarerBesoin(self::PROJET, 'cuisinier', '3', '18/01/2027', '12/02/2027', 'ferme', 'camille-cp'));
            self::fail('Un profil inconnu doit être refusé.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['profil'], array_keys($erreur->erreurs));
        }
        self::assertSame([], $this->base->besoins);
    }

    public function testToutesLesErreursSontRendueEnsembleSansEnregistrer(): void
    {
        try {
            $this->declarer(new DeclarerBesoin(self::PROJET, '', '', '', '', '', 'camille-cp'));
            self::fail('Une saisie vide doit être refusée.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['profil', 'jours', 'du', 'au', 'certitude'], array_keys($erreur->erreurs));
        }
        self::assertSame([], $this->base->besoins);
    }

    // Audit sécurité S7 n° 2, US-053 CA-2 : plafond de 20 de besoins par projet.
    public function testLePlafondDeBesoinsParProjetRefuseLeBesoinEnTrop(): void
    {
        for ($i = 0; $i < 20; ++$i) {
            $this->declarer(new DeclarerBesoin(self::PROJET, 'qa', '2', '18/01/2027', '12/02/2027', 'probable', 'camille-cp'));
        }
        $this->declarer(new DeclarerBesoin(self::AUTRE, 'qa', '2', '18/01/2027', '12/02/2027', 'probable', 'camille-cp'));

        try {
            $this->declarer(new DeclarerBesoin(self::PROJET, 'qa', '2', '18/01/2027', '12/02/2027', 'probable', 'camille-cp'));
            self::fail('Le 21e besoin du projet doit être refusé.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['besoins' => 'Un projet ne peut pas porter plus de 20 besoins : supprimez-en avant d\'en déclarer un autre.'], $erreur->erreurs);
        }
        self::assertCount(21, $this->base->besoins);
    }

    public function testSupprimerUnBesoinDuProjetLeRetire(): void
    {
        $besoin = $this->declarer(new DeclarerBesoin(self::PROJET, 'qa', '2', '18/01/2027', '12/02/2027', 'probable', 'camille-cp'));

        (new SupprimerBesoinHandler($this->base))(new SupprimerBesoin(self::PROJET, $besoin->id));

        self::assertSame([], $this->base->besoins);
    }

    public function testSupprimerLeBesoinDUnAutreProjetEstUneErreurInconnue(): void
    {
        $besoin = $this->declarer(new DeclarerBesoin(self::AUTRE, 'qa', '2', '18/01/2027', '12/02/2027', 'probable', 'camille-cp'));

        $this->expectException(BesoinInconnu::class);

        (new SupprimerBesoinHandler($this->base))(new SupprimerBesoin(self::PROJET, $besoin->id));
    }

    public function testLesBesoinsDuProjetDisentCouvertNonCouvertEtCouvertEnProvisoire(): void
    {
        $nonCouvert = $this->declarer(new DeclarerBesoin(self::PROJET, 'dev_back', '5', '18/01/2027', '29/01/2027', 'ferme', 'camille-cp'));
        $couvert = $this->declarer(new DeclarerBesoin(self::PROJET, 'dev_front', '4', '18/01/2027', '29/01/2027', 'ferme', 'camille-cp'));
        $provisoire = $this->declarer(new DeclarerBesoin(self::PROJET, 'qa', '2', '25/01/2027', '29/01/2027', 'probable', 'camille-cp'));
        $this->couvertures
            ->ligne(self::PROJET, 'dev_back', '2027-01-18', '5', ferme: '1', besoinId: $nonCouvert->id)
            ->ligne(self::PROJET, 'dev_back', '2027-01-25', '5', ferme: '1', besoinId: $nonCouvert->id)
            ->ligne(self::PROJET, 'dev_front', '2027-01-18', '4', ferme: '4', besoinId: $couvert->id)
            ->ligne(self::PROJET, 'dev_front', '2027-01-25', '4', ferme: '4', besoinId: $couvert->id)
            ->ligne(self::PROJET, 'qa', '2027-01-25', '2', provisoire: '2', besoinId: $provisoire->id);

        $besoins = (new BesoinsDuProjetHandler($this->base, $this->couvertures))(self::PROJET);

        self::assertCount(3, $besoins->besoins);
        $parId = [];
        foreach ($besoins->besoins as $vue) {
            $parId[$vue->besoin->id] = $vue;
        }
        self::assertSame(EtatCouverture::NonCouvert, $parId[$nonCouvert->id]->etat);
        self::assertSame('8.00', $parId[$nonCouvert->id]->nonCouvert->enTexte());
        self::assertSame(EtatCouverture::Couvert, $parId[$couvert->id]->etat);
        self::assertSame(EtatCouverture::CouvertEnProvisoire, $parId[$provisoire->id]->etat);
        self::assertSame('8.00', $besoins->nonCouvertTotal->enTexte());
    }

    public function testSansBesoinLaListeEstVideEtLeTotalNul(): void
    {
        $besoins = (new BesoinsDuProjetHandler($this->base, $this->couvertures))(self::PROJET);

        self::assertSame([], $besoins->besoins);
        self::assertTrue($besoins->nonCouvertTotal->estNul());
    }

    private function declarer(DeclarerBesoin $commande): \App\Projet\Domain\Besoin
    {
        $profils = (new RessourcesEnMemoire())->personne('Léa', 'dev_back', '2027-01-04')->personne('Marc', 'dev_front', '2027-01-04')->personne('Nina', 'qa', '2027-01-04');

        return (new DeclarerBesoinHandler($this->base, $profils, $this->horloge, new EcheancesEnMemoire()))($commande);
    }
}
