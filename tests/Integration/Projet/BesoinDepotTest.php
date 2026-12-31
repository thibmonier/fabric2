<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\Besoin;
use App\Projet\Domain\BesoinRepository;
use App\Projet\Domain\CertitudeBesoin;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-047 : le dépôt des besoins déclarés, sur PostgreSQL réel.
final class BesoinDepotTest extends KernelTestCase
{
    use ResetDatabase;

    private BesoinRepository $depot;
    private string $projet;

    protected function setUp(): void
    {
        $depot = self::getContainer()->get(BesoinRepository::class);
        self::assertInstanceOf(BesoinRepository::class, $depot);
        $this->depot = $depot;
        $this->projet = (new BaseProjets(self::getContainer()->get(Connection::class)))->creerProjet();
    }

    public function testUnBesoinAjouteEstRelu(): void
    {
        $besoin = $this->besoin('dev_back', '2027-02-01');
        $this->depot->ajouter($besoin);

        $relu = $this->depot->parId($besoin->id);

        self::assertNotNull($relu);
        self::assertSame(['dev_back', '3.5', CertitudeBesoin::Ferme, 'camille-cp'], [$relu->profil, $relu->joursParSemaine, $relu->certitude, $relu->declarePar]);
        self::assertSame(['2027-02-01', '2027-02-26'], [$relu->du->format('Y-m-d'), $relu->au->format('Y-m-d')]);
    }

    public function testLesBesoinsDuProjetSontTriesParDebutPuisProfil(): void
    {
        $this->depot->ajouter($this->besoin('qa', '2027-03-01'));
        $this->depot->ajouter($this->besoin('dev_back', '2027-02-01'));

        self::assertSame(['dev_back', 'qa'], array_map(static fn(Besoin $b): string => $b->profil, $this->depot->duProjet($this->projet)));
        self::assertSame([], $this->depot->duProjet('0194f1c2-0009-7000-8000-000000000009'));
    }

    public function testUnBesoinSupprimeNExistePlusEtUnIdentifiantInvalideEstInconnu(): void
    {
        $besoin = $this->besoin('qa', '2027-02-01');
        $this->depot->ajouter($besoin);

        $this->depot->supprimer($besoin->id);

        self::assertNull($this->depot->parId($besoin->id));
        self::assertNull($this->depot->parId('pas-un-uuid'));
        self::assertSame([], $this->depot->duProjet('pas-un-uuid'));
    }

    private function besoin(string $profil, string $du): Besoin
    {
        $fin = (new \DateTimeImmutable($du))->modify('+25 days');

        return Besoin::declarer($this->depot->identifiantSuivant(), $this->projet, $profil, '3.5', $du, $fin->format('Y-m-d'), 'ferme', 'camille-cp', new \DateTimeImmutable('2027-01-04T09:00:00+01:00'));
    }
}
