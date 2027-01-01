<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Domain\BesoinsLecture;
use App\Statistiques\Domain\FiltreAffectations;
use App\Statistiques\Infrastructure\Doctrine\DbalBesoinsLecture;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-047 sur PostgreSQL réel : un besoin se lit par semaine, avec les jours affectés du même profil sur le même projet.
final class BesoinsLectureTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testUnBesoinSeLitParSemaineDuLundiDeSonDebutAuLundiDeSaFin(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterBesoin($projet, 'dev_back', '3', '2027-01-20', '2027-02-04');

        $lignes = $this->lecture()->couvertures(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-03-01'));

        self::assertSame(['2027-01-18', '2027-01-25', '2027-02-01'], array_map(static fn($l): string => $l->semaine->format('Y-m-d'), $lignes), 'Du mercredi 20/01 au jeudi 04/02 : trois semaines.');
        self::assertSame('3.00', $lignes[0]->besoin->enTexte());
        self::assertSame('Projet 1', $lignes[0]->projetNom);
    }

    public function testLesAffectationsDuMemeProfilEtDuMemeProjetCouvrentLeBesoin(): void
    {
        $projet = $this->base->creerProjet();
        $autre = $this->base->creerProjet();
        $this->base->ajouterBesoin($projet, 'dev_back', '4', '2027-01-18', '2027-01-24');
        $julie = $this->base->creerCollaborateur('dev_back');
        $paul = $this->base->creerCollaborateur('qa');
        $this->base->ajouterAffectation($projet, $julie, '2027-01-18', '2.5');
        $this->base->ajouterAffectation($projet, $julie, '2027-01-18', '1', 'provisoire');
        $this->base->ajouterAffectation($projet, $paul, '2027-01-18', '5');
        $this->base->ajouterAffectation($autre, $julie, '2027-01-18', '5');

        $lignes = $this->lecture()->couvertures(new \DateTimeImmutable('2027-01-18'), new \DateTimeImmutable('2027-01-18'));

        self::assertCount(1, $lignes);
        self::assertSame(['2.50', '1.00', '0.50'], [$lignes[0]->ferme->enTexte(), $lignes[0]->provisoire->enTexte(), $lignes[0]->nonCouvert()->enTexte()], 'Ni le profil QA ni l\'autre projet ne comptent.');
    }

    // US-058 CA-3 : les besoins suivent le client et le type du projet.
    public function testUS058LesBesoinsSuiventLeClientEtLeTypeDeLeurProjet(): void
    {
        $forfait = $this->base->creerProjet();
        $autreClient = $this->base->creerClient('Banque du Littoral');
        $regie = $this->base->creerProjet(clientId: $autreClient, type: 'regie');
        $this->base->ajouterBesoin($forfait, 'dev_back', '2', '2027-01-18', '2027-01-24');
        $this->base->ajouterBesoin($regie, 'qa', '1', '2027-01-18', '2027-01-24');
        $lundi = new \DateTimeImmutable('2027-01-18');

        $duClient = $this->lecture()->couvertures($lundi, $lundi, null, null, FiltreAffectations::depuis($autreClient, null));
        $duType = $this->lecture()->couvertures($lundi, $lundi, null, null, FiltreAffectations::depuis(null, 'forfait'));

        self::assertSame(['qa'], array_map(static fn($l): string => $l->profil, $duClient));
        self::assertSame(['dev_back'], array_map(static fn($l): string => $l->profil, $duType));
        self::assertCount(2, $this->lecture()->couvertures($lundi, $lundi));
    }

    public function testLesSemainesHorsDeLaPlageSontIgnoreesEtLeProfilFiltre(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterBesoin($projet, 'dev_back', '3', '2027-01-04', '2027-03-01');
        $this->base->ajouterBesoin($projet, 'qa', '2', '2027-01-18', '2027-01-24');

        $toutes = $this->lecture()->couvertures(new \DateTimeImmutable('2027-01-18'), new \DateTimeImmutable('2027-01-25'));
        $qa = $this->lecture()->couvertures(new \DateTimeImmutable('2027-01-18'), new \DateTimeImmutable('2027-01-25'), profil: 'qa');
        $duProjet = $this->lecture()->couvertures(new \DateTimeImmutable('2027-01-18'), new \DateTimeImmutable('2027-01-25'), projetId: $this->base->creerProjet());

        self::assertCount(3, $toutes, 'dev_back sur 2 semaines et qa sur 1.');
        self::assertCount(1, $qa);
        self::assertSame([], $duProjet);
    }

    public function testSansBesoinDeclareLaLectureEstVide(): void
    {
        self::assertSame([], $this->lecture()->couvertures(new \DateTimeImmutable('2027-01-04'), new \DateTimeImmutable('2027-03-29')));
    }

    private function lecture(): BesoinsLecture
    {
        return new DbalBesoinsLecture($this->connexion);
    }
}
