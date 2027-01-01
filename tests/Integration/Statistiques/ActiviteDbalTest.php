<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\ActiviteLecture;
use App\Statistiques\Domain\CategorieActivite;
use App\Statistiques\Domain\SeuilsIntercontratRepository;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\ParameterType;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-019 sur PostgreSQL réel : activité par personne facturable et par semaine (CA-1, CA-4, CA-5) et seuils d'intercontrat en base.
final class ActiviteDbalTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testChaquePersonneFacturableEstLueParSemaineAvecSesJours(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev');
        $paul = $this->base->creerCollaborateur('qa');
        $this->base->ajouterAffectation($projet, $julie, '2027-01-04', '5');
        $this->base->ajouterAffectation($projet, $julie, '2027-01-11', '2.5', 'provisoire');
        $this->base->ajouterAffectation($projet, $julie, '2027-01-11', '1', 'provisoire');
        $this->base->ajouterAbsence($paul, '2027-01-11', '5');

        $lignes = $this->lecture()->personnes(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-01-11'));

        self::assertCount(4, $lignes, '2 personnes × 2 semaines, même sans affectation.');
        $parCategorie = array_map(static fn($l): string => $l->semaine->format('m-d') . ' ' . $l->categorie()->value, $lignes);
        sort($parCategorie);
        self::assertSame(['01-04 ferme', '01-04 sans_mission', '01-11 conges', '01-11 provisoire'], $parCategorie);
        $provisoire = array_values(array_filter($lignes, static fn($l): bool => CategorieActivite::Provisoire === $l->categorie()))[0] ?? self::fail('Une ligne provisoire attendue.');
        self::assertSame('3.50', $provisoire->provisoire->enTexte(), 'Les affectations de la semaine s\'additionnent.');
        self::assertSame('5.00', $provisoire->capacite->enTexte());
    }

    public function testCA5UnePersonneNonFacturableNEstJamaisLue(): void
    {
        $this->base->creerCollaborateur('dev');
        $nonFacturable = $this->base->creerCollaborateur('support');
        $this->connexion->update('collaborateur', ['facturable' => false], ['id' => $nonFacturable], ['facturable' => ParameterType::BOOLEAN]);

        $lignes = $this->lecture()->personnes(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-01-04'));

        self::assertCount(1, $lignes);
    }

    public function testLesAffectationsHorsDeLaPlageSontIgnorees(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev');
        $this->base->ajouterAffectation($projet, $julie, '2026-12-28', '5');
        $this->base->ajouterAffectation($projet, $julie, '2027-02-01', '5');

        $lignes = $this->lecture()->personnes(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-01-25'));

        self::assertCount(4, $lignes);
        self::assertSame([CategorieActivite::SansMission->value], array_values(array_unique(array_map(static fn($l): string => $l->categorie()->value, $lignes))));
    }

    public function testCA4AucunMotifDAbsenceNEstStockeNiLu(): void
    {
        $colonnes = $this->connexion->fetchFirstColumn("SELECT column_name FROM information_schema.columns WHERE table_name = 'absence' ORDER BY column_name");

        self::assertSame(['cle_source', 'collaborateur_id', 'id', 'jours', 'semaine', 'source_id'], $colonnes);
    }

    public function testLesSeuilsDIntercontratSontEnBaseALOrangeDixEtRougeQuinze(): void
    {
        $seuils = $this->seuils()->seuils();

        self::assertSame(['10.00', '15.00'], [$seuils->orange->enTexte(), $seuils->rouge->enTexte()]);
    }

    public function testLesSeuilsSontModifiablesEnBaseSansRedeploiement(): void
    {
        $this->connexion->update('seuil_intercontrat', ['pourcentage' => '8'], ['niveau' => 'orange']);
        $this->connexion->update('seuil_intercontrat', ['pourcentage' => '20.5'], ['niveau' => 'rouge']);

        $seuils = $this->seuils()->seuils();

        self::assertSame(['8.00', '20.50'], [$seuils->orange->enTexte(), $seuils->rouge->enTexte()]);
    }

    public function testSansLigneEnBaseLesValeursDuCdcSAppliquent(): void
    {
        $this->connexion->executeStatement('DELETE FROM seuil_intercontrat');

        $seuils = $this->seuils()->seuils();

        self::assertSame(['10.00', '15.00'], [$seuils->orange->enTexte(), $seuils->rouge->enTexte()]);
    }

    public function testLaBaseRefuseUnSeuilAuDessusDeCent(): void
    {
        $this->expectException(DriverException::class);

        $this->connexion->update('seuil_intercontrat', ['pourcentage' => '101'], ['niveau' => 'rouge']);
    }

    #[Group('performance')]
    public function testLaRequeteResteSous200MillisecondesPourTrenteDeuxPersonnesEtQuatreSemaines(): void
    {
        $projet = $this->base->creerProjet();
        for ($i = 0; $i < 32; ++$i) {
            $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev'), '2027-01-04', '5');
        }

        $this->lecture()->personnes(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-01-04')); // échauffe la connexion : on mesure la requête, pas son ouverture
        // Meilleure de 5 mesures : la suite tourne sur 4 processus en parallèle, une seule mesure dépend de la charge de la machine.
        $duree = \INF;
        $lignes = [];
        for ($essai = 0; $essai < 5; ++$essai) {
            $debut = microtime(true);
            $lignes = $this->lecture()->personnes(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-01-25'));
            $duree = min($duree, (microtime(true) - $debut) * 1000);
        }

        self::assertCount(128, $lignes);
        self::assertLessThan(200, $duree, 'Budget du shortcut : pas de table de faits tant que la requête reste sous 200 ms.');
    }

    private function lecture(): ActiviteLecture
    {
        return self::getContainer()->get(ActiviteLecture::class);
    }

    private function seuils(): SeuilsIntercontratRepository
    {
        return self::getContainer()->get(SeuilsIntercontratRepository::class);
    }
}
