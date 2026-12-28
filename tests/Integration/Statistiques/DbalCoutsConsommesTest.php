<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\CoutsConsommes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// TASK-061 sur PostgreSQL réel : coût du consommé valorisé par profil (jamais par personne) et nombre de personnes distinctes.
final class DbalCoutsConsommesTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private \DateTimeImmutable $jour;

    protected function setUp(): void
    {
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->jour = new \DateTimeImmutable('2026-12-28');
        $this->base->definirCoutProfil('dev', '400');
        $this->base->definirCoutProfil('archi', '700');
    }

    public function testLeCoutEstLaSommeDesJoursParLeTarifDuProfil(): void
    {
        $projet = $this->base->creerProjet();
        $dev = $this->base->creerCollaborateur('dev');
        $archi = $this->base->creerCollaborateur('archi');
        $this->base->ajouterTempsDe($dev, $projet, null, '2026-01-05', '10');
        $this->base->ajouterTempsDe($dev, $projet, null, '2026-01-06', '2.5');
        $this->base->ajouterTempsDe($archi, $projet, null, '2026-01-05', '1');

        $cout = $this->couts()->coutConsomme($projet, $this->jour);

        // 12,5 j × 400 € + 1 j × 700 €
        self::assertSame('5700.00', $cout->euros?->enTexte());
        self::assertSame(2, $cout->personnes);
    }

    public function testLeTarifAppliqueEstCeluiEnVigueurLeJourTravaille(): void
    {
        $this->base->definirCoutProfil('dev', '450', '2026-07-01');
        $projet = $this->base->creerProjet();
        $dev = $this->base->creerCollaborateur('dev');
        $this->base->ajouterTempsDe($dev, $projet, null, '2026-06-30', '1');
        $this->base->ajouterTempsDe($dev, $projet, null, '2026-07-01', '1');

        self::assertSame('850.00', $this->couts()->coutConsomme($projet, $this->jour)->euros?->enTexte());
    }

    public function testLesTempsApresLeJourEtLesAutresProjetsNeCompentPas(): void
    {
        $projet = $this->base->creerProjet();
        $autre = $this->base->creerProjet();
        $dev = $this->base->creerCollaborateur('dev');
        $this->base->ajouterTempsDe($dev, $projet, null, '2026-12-28', '1');
        $this->base->ajouterTempsDe($dev, $projet, null, '2026-12-29', '5');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('archi'), $autre, null, '2026-01-05', '3');

        $cout = $this->couts()->coutConsomme($projet, $this->jour);

        self::assertSame('400.00', $cout->euros?->enTexte());
        self::assertSame(1, $cout->personnes);
    }

    public function testUneMemePersonneNEstCompteeQuUneFois(): void
    {
        $projet = $this->base->creerProjet();
        $dev = $this->base->creerCollaborateur('dev');
        foreach (['2026-01-05', '2026-01-06', '2026-01-07'] as $jour) {
            $this->base->ajouterTempsDe($dev, $projet, null, $jour, '1');
        }

        self::assertSame(1, $this->couts()->coutConsomme($projet, $this->jour)->personnes);
    }

    public function testUnTempsSansTarifRendLeCoutInconnuMaisCompteLaPersonne(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, null, '2026-01-05', '1');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur(null), $projet, null, '2026-01-05', '1');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('inconnu'), $projet, null, '2026-01-05', '1');

        $cout = $this->couts()->coutConsomme($projet, $this->jour);

        self::assertNull($cout->euros);
        self::assertSame(3, $cout->personnes);
    }

    public function testUnTempsAvantLePremierTarifRendLeCoutInconnu(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, null, '2019-12-31', '1');

        self::assertNull($this->couts()->coutConsomme($projet, $this->jour)->euros);
    }

    public function testUnProjetSansTempsAUnCoutNulEtAucunePersonne(): void
    {
        $cout = $this->couts()->coutConsomme($this->base->creerProjet(), $this->jour);

        self::assertSame('0.00', $cout->euros?->enTexte());
        self::assertSame(0, $cout->personnes);
    }

    public function testUnProjetInconnuOuMalFormeAUnCoutNulSansErreur(): void
    {
        self::assertSame(0, $this->couts()->coutConsomme('pas-un-uuid', $this->jour)->personnes);
        self::assertSame(0, $this->couts()->coutConsomme('0194f1c2-0001-7000-8000-0000000000ff', $this->jour)->personnes);
    }

    public function testUnCoutJournalierNegatifOuUnTarifEnDoubleEstRefuseEnBase(): void
    {
        $connexion = self::getContainer()->get(Connection::class);

        try {
            $this->base->definirCoutProfil('dev', '-1', '2027-01-01');
            self::fail('Un coût négatif doit être refusé.');
        } catch (DriverException) {
            self::assertSame(2, $connexion->fetchOne('SELECT COUNT(*) FROM cout_profil'));
        }
        $this->expectException(DriverException::class);
        $this->base->definirCoutProfil('dev', '410'); // même profil, même date de début : doublon
    }

    private function couts(): CoutsConsommes
    {
        $couts = self::getContainer()->get(CoutsConsommes::class);
        self::assertInstanceOf(CoutsConsommes::class, $couts);

        return $couts;
    }
}
