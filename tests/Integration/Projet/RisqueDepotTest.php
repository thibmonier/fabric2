<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Domain\GraviteRisque;
use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueRepository;
use App\Projet\Domain\StatutRisque;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-060 : le dépôt des risques, sur PostgreSQL réel, dont le verrou du projet qui tient le plafond de trois.
final class RisqueDepotTest extends KernelTestCase
{
    use ResetDatabase;

    private RisqueRepository $depot;
    private Connection $connexion;
    private string $projet;

    protected function setUp(): void
    {
        $depot = self::getContainer()->get(RisqueRepository::class);
        $this->depot = $depot;
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->projet = (new BaseProjets($this->connexion))->creerProjet();
    }

    public function testUnRisqueAjouteEstRelu(): void
    {
        $risque = $this->risque('Prestataire', '2027-01-29');
        $this->depot->ajouter($risque);

        $relu = $this->depot->parId($risque->id);

        self::assertNotNull($relu);
        self::assertSame(['Prestataire', GraviteRisque::Moyenne, 'Agir', 'Camille', StatutRisque::Ouvert, 'camille-cp'], [$relu->libelle, $relu->gravite, $relu->action, $relu->responsable, $relu->statut, $relu->creePar]);
        self::assertSame('2027-01-29', $relu->echeance->format('Y-m-d'));
        self::assertNull($relu->closLe);
    }

    public function testModifierPuisCloreSontPersistes(): void
    {
        $risque = $this->risque('Prestataire', '2027-01-29');
        $this->depot->ajouter($risque);
        $this->depot->mettreAJour($risque->modifier('Autre', 'elevee', 'Autre action', 'Alex', '05/02/2027'));
        $this->depot->mettreAJour($this->depot->parId($risque->id)?->clore(new \DateTimeImmutable('2027-01-05T09:00:00+01:00')) ?? $risque);

        $relu = $this->depot->parId($risque->id);

        self::assertNotNull($relu);
        self::assertSame(['Autre', GraviteRisque::Elevee, 'Alex', '2027-02-05', StatutRisque::Clos], [$relu->libelle, $relu->gravite, $relu->responsable, $relu->echeance->format('Y-m-d'), $relu->statut]);
        self::assertSame('2027-01-05', $relu->closLe?->format('Y-m-d'));
    }

    public function testLesOuvertsDuProjetSontTriesParEcheanceEtLesClosNeComptentPas(): void
    {
        $this->depot->ajouter($this->risque('Tardif', '2027-03-01'));
        $this->depot->ajouter($this->risque('Précoce', '2027-01-10'));
        $clos = $this->risque('Clos', '2027-01-05')->clore(new \DateTimeImmutable('2027-01-06T09:00:00+01:00'));
        $this->depot->ajouter($clos);

        self::assertSame(['Précoce', 'Tardif'], array_map(static fn(Risque $r): string => $r->libelle, $this->depot->ouvertsDuProjet($this->projet)));
        self::assertSame(2, $this->depot->nombreOuverts($this->projet));
        self::assertSame([], $this->depot->ouvertsDuProjet('pas-un-uuid'));
        self::assertSame(0, $this->depot->nombreOuverts('pas-un-uuid'));
        self::assertNull($this->depot->parId('pas-un-uuid'));
    }

    // Deux déclarations simultanées : la seconde attend le verrou du projet au lieu de compter avant l'insertion de la première.
    public function testLeVerrouDuProjetEstPrisDansLaTransaction(): void
    {
        // Seconde connexion, sur la même base : le verrou du projet est visible d'une autre session.
        $autre = DriverManager::getConnection($this->connexion->getParams()); // @phpstan-ignore argument.type
        $this->connexion->beginTransaction();
        try {
            $this->depot->verrouillerProjet($this->projet);

            $this->expectException(DriverException::class);
            $this->expectExceptionMessageMatches('/could not obtain lock/');
            $autre->fetchOne('SELECT id FROM projet WHERE id = :id FOR UPDATE NOWAIT', ['id' => $this->projet]);
        } finally {
            $this->connexion->rollBack();
            $autre->close();
        }
    }

    private function risque(string $libelle, string $echeance): Risque
    {
        return Risque::declarer($this->depot->identifiantSuivant(), $this->projet, $libelle, 'moyenne', 'Agir', 'Camille', $echeance, 'camille-cp', new \DateTimeImmutable('2027-01-04T09:00:00+01:00'));
    }
}
