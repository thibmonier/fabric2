<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\FiltreAffectations;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RessourcesLecture;
use App\Statistiques\Domain\SeuilsOccupation;
use App\Statistiques\Domain\StatutOccupation;
use App\Statistiques\Infrastructure\Doctrine\DbalRessourcesLecture;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-046 sur PostgreSQL réel : chaque personne facturable, chaque semaine, avec son profil, sa charge et ses congés ; mesure de la requête sur 52 semaines.
final class RessourcesDbalTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testChaquePersonneEstLueParSemaineAvecSonProfilSaChargeEtSesConges(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $paul = $this->base->creerCollaborateur('qa');
        $this->base->ajouterAffectation($projet, $julie, '2027-01-04', '4');
        $this->base->ajouterAffectation($projet, $julie, '2027-01-04', '1.5', 'provisoire');
        $this->base->ajouterAbsence($paul, '2027-01-11', '5');

        $lignes = $this->lecture()->personnes(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-01-11'));

        self::assertCount(4, $lignes, '2 personnes × 2 semaines, même sans affectation.');
        $seuils = new SeuilsOccupation(Quantite::depuis('80'), Quantite::depuis('100'));
        $statuts = array_map(static fn($l): string => $l->semaine->format('m-d') . ' ' . $l->profil . ' ' . $l->statut($seuils)->value, $lignes);
        sort($statuts);
        self::assertSame(['01-04 dev_back surcharge', '01-04 qa libre', '01-11 dev_back libre', '01-11 qa conges'], $statuts);
        self::assertSame(StatutOccupation::Surcharge, $lignes[0]->statut($seuils));
        self::assertSame('110.00', $lignes[0]->taux()?->enTexte(), '5,5 j ÷ 5 j.');
    }

    public function testLeFiltreDeProfilEtLaListeDesProfils(): void
    {
        $this->base->creerCollaborateur('qa');
        $this->base->creerCollaborateur('dev_back');
        $this->base->creerCollaborateur('qa');
        $this->base->creerCollaborateur(null);
        $nonFacturable = $this->base->creerCollaborateur('support');
        $this->connexion->update('collaborateur', ['facturable' => false], ['id' => $nonFacturable], ['facturable' => ParameterType::BOOLEAN]);

        $qa = $this->lecture()->personnes(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-01-04'), 'qa');

        self::assertCount(2, $qa);
        self::assertSame(['dev_back', 'qa'], $this->lecture()->profils(), 'Ni le profil vide ni celui d\'une personne non facturable.');
    }

    // US-058 CA-3 : le client et le type ne gardent que les personnes et la charge des projets retenus.
    public function testUS058LeClientEtLeTypeNeGardentQueLesAffectationsDeLeursProjets(): void
    {
        $forfait = $this->base->creerProjet();
        $autreClient = $this->base->creerClient('Banque du Littoral');
        $regie = $this->base->creerProjet(clientId: $autreClient, type: 'regie');
        $julie = $this->base->creerCollaborateur('dev_back');
        $paul = $this->base->creerCollaborateur('qa');
        $this->base->ajouterAffectation($forfait, $julie, '2027-01-04', '3');
        $this->base->ajouterAffectation($regie, $julie, '2027-01-04', '2');
        $this->base->ajouterAffectation($regie, $paul, '2027-01-04', '4');
        $debut = new \DateTimeImmutable('2027-01-04');

        $duClient = $this->lecture()->personnes($debut, $debut, null, FiltreAffectations::depuis($autreClient, null));
        $duType = $this->lecture()->personnes($debut, $debut, null, FiltreAffectations::depuis(null, 'forfait'));

        self::assertSame(['2.00', '4.00'], array_map(static fn($l): string => $l->ferme->enTexte(), $duClient), 'Julie n\'a que ses 2 j du client.');
        self::assertCount(2, $duClient);
        self::assertCount(1, $duType, 'Paul n\'a aucune affectation sur un forfait.');
        self::assertSame('3.00', $duType[0]->ferme->enTexte());
        self::assertFalse($this->lecture()->affectationsConnues($debut, $debut, FiltreAffectations::depuis($this->base->creerClient('Sans projet'), null)));
        self::assertTrue($this->lecture()->affectationsConnues($debut, $debut, FiltreAffectations::depuis($autreClient, null)));
    }

    public function testLesAffectationsSontConnuesSeulementSiUneExisteSurLaPlage(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), '2027-01-11', '2');

        self::assertTrue($this->lecture()->affectationsConnues(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-01-25')));
        self::assertFalse($this->lecture()->affectationsConnues(new \DateTimeImmutable('2027-02-01'), new \DateTimeImmutable('2027-02-22')));
    }

    public function testAucunMotifDAbsenceNEstLu(): void
    {
        self::assertSame(
            ['cle_source', 'collaborateur_id', 'id', 'jours', 'semaine', 'source_id'],
            $this->connexion->fetchFirstColumn("SELECT column_name FROM information_schema.columns WHERE table_name = 'absence' ORDER BY column_name"),
        );
    }

    #[Group('performance')]
    public function testLaLectureDeCentPersonnesSurCinquanteDeuxSemainesResteSousDeuxCentsMillisecondes(): void
    {
        $projet = $this->base->creerProjet();
        for ($i = 0; $i < 100; ++$i) {
            $this->base->creerCollaborateur(['dev_back', 'qa', 'devops', 'ux'][$i % 4]);
        }
        $this->connexion->executeStatement(
            "INSERT INTO affectation (id, collaborateur_id, projet_id, semaine, jours, nature, source_id, cle_source)
             SELECT gen_random_uuid(), c.id, :projet, (DATE '2027-01-04' + (s * 7)), 4, CASE WHEN s % 5 = 0 THEN 'provisoire' ELSE 'ferme' END, c.source_id, 'perf-' || c.id || '-' || s
             FROM collaborateur c CROSS JOIN generate_series(0, 51) AS s",
            ['projet' => $projet],
        );
        $this->connexion->executeStatement('ANALYZE affectation');
        $lecture = $this->lecture();
        $lecture->personnes(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-01-04')); // échauffe la connexion
        $duree = \INF;
        $lignes = [];
        for ($essai = 0; $essai < 5; ++$essai) {
            $debut = microtime(true);
            $lignes = $lecture->personnes(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-12-27'));
            $duree = min($duree, (microtime(true) - $debut) * 1000);
        }

        self::assertCount(5200, $lignes);
        self::assertLessThan(200, $duree, 'Budget du shortcut : pas de table de faits tant que la requête reste sous 200 ms.');
    }

    private function lecture(): RessourcesLecture
    {
        return new DbalRessourcesLecture($this->connexion);
    }
}
