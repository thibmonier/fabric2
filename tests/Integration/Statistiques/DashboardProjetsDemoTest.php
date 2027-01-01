<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\PointsHebdoFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Projet\Infrastructure\Fixtures\AlertesFixtures;
use App\Statistiques\Domain\DonneesProjets;
use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Domain\SanteProjet;
use App\Statistiques\Infrastructure\Doctrine\DbalProjetsDashboardLecture;
use App\Tests\Support\HorlogeFigee;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-057 (TASK-438) : la démonstration montre au dashboard Projets les trois niveaux de santé, les deux types de projet de l'import et plusieurs chefs de projet.
final class DashboardProjetsDemoTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLaDemonstrationMontreLesTroisNiveauxDeSanteSurLesDouzeProjetsActifs(): void
    {
        $donnees = $this->chargerEtLire();

        self::assertCount(12, $donnees->projets);
        $sante = array_count_values(array_map(static fn($p): string => $p->sante?->value ?? 'non_evalue', $donnees->projets));
        foreach ([SanteProjet::Critique, SanteProjet::ASurveiller, SanteProjet::SousControle] as $niveau) {
            self::assertGreaterThanOrEqual(1, $sante[$niveau->value] ?? 0, $niveau->libelle());
        }
        self::assertArrayNotHasKey('non_evalue', $sante, 'Tous les projets de la démonstration sont évalués.');
    }

    public function testLesProjetsDeLaDemonstrationOntDeuxTypesPlusieursChefsUneDeriveEtDesFaits(): void
    {
        $donnees = $this->chargerEtLire();

        self::assertEqualsCanonicalizing(['forfait', 'regie'], array_values(array_unique(array_map(static fn($p): string => $p->type, $donnees->projets))));
        self::assertGreaterThanOrEqual(3, \count(array_unique(array_map(static fn($p): string => $p->chefProjet, $donnees->projets))));
        self::assertNotNull($donnees->projets[0]->derive());
        self::assertGreaterThan(0, $donnees->personnes);
    }

    public function testRechargerLeJeuNeDoublePasLesProjetsActifs(): void
    {
        $this->chargerEtLire();
        $conteneur = self::getContainer();
        $conteneur->get(AlertesFixtures::class)->load($conteneur->get(EntityManagerInterface::class));

        self::assertCount(12, $this->lire()->projets);
    }

    private function chargerEtLire(): DonneesProjets
    {
        self::bootKernel();
        $conteneur = self::getContainer();
        $manager = $conteneur->get(EntityManagerInterface::class);
        (new SourcesFixtures())->load($manager);
        $conteneur->get(JeuFictifFixtures::class)->load($manager);
        $conteneur->get(PointsHebdoFixtures::class)->load($manager);
        $conteneur->get(AlertesFixtures::class)->load($manager);

        return $this->lire();
    }

    private function lire(): DonneesProjets
    {
        return (new DbalProjetsDashboardLecture(self::getContainer()->get(Connection::class)))->lire(FiltresProjets::depuis(null, null, null, null), new \DateTimeImmutable(HorlogeFigee::jour()));
    }
}
