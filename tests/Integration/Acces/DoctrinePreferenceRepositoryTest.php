<?php

declare(strict_types=1);

namespace App\Tests\Integration\Acces;

use App\Acces\Domain\PreferenceRepository;
use App\Acces\Domain\Role;
use App\Acces\Domain\Theme;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// TASK-044 : préférence de thème en base (table preference_utilisateur), clair tant que rien n'est choisi.
final class DoctrinePreferenceRepositoryTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private PreferenceRepository $repository;

    protected function setUp(): void
    {
        $repository = self::getContainer()->get('test.' . PreferenceRepository::class);
        self::assertInstanceOf(PreferenceRepository::class, $repository);
        $this->repository = $repository;
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
    }

    public function testSansChoixLeThemeEstClair(): void
    {
        self::assertSame(Theme::Clair, $this->repository->themeDe('camille-cp'));
    }

    public function testLeChoixDuThemeSombreEstConserve(): void
    {
        $this->repository->definirTheme('camille-cp', Theme::Sombre);
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        self::assertSame(Theme::Sombre, $this->repository->themeDe('camille-cp'));
    }

    public function testChangerDeThemeRemplaceLaPreferenceSansLaDupliquer(): void
    {
        $this->repository->definirTheme('camille-cp', Theme::Sombre);
        $this->repository->definirTheme('camille-cp', Theme::Clair);

        self::assertSame(Theme::Clair, $this->repository->themeDe('camille-cp'));
        self::assertSame(1, $this->connexion()->fetchOne('SELECT COUNT(*) FROM preference_utilisateur'));
    }

    public function testSansChoixLesGraphiquesSontClairs(): void
    {
        self::assertSame(Theme::Clair, $this->repository->themeGraphiquesDe('camille-cp'));
    }

    public function testLeChoixDesGraphiquesSombresEstConserveSansToucherAuTheme(): void
    {
        $this->repository->definirThemeGraphiques('camille-cp', Theme::Sombre);
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        self::assertSame(Theme::Sombre, $this->repository->themeGraphiquesDe('camille-cp'));
        self::assertSame(Theme::Clair, $this->repository->themeDe('camille-cp'));
    }

    public function testChoisirLeThemeConserveLeChoixDesGraphiques(): void
    {
        $this->repository->definirThemeGraphiques('camille-cp', Theme::Sombre);
        $this->repository->definirTheme('camille-cp', Theme::Sombre);
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        self::assertSame(Theme::Sombre, $this->repository->themeGraphiquesDe('camille-cp'));
    }

    public function testLaBaseRefuseUnThemeDeGraphiquesInconnu(): void
    {
        $this->expectException(DriverException::class);

        $this->connexion()->executeStatement("INSERT INTO preference_utilisateur (utilisateur_code, theme, theme_graphiques) VALUES ('camille-cp', 'clair', 'violet')");
    }

    public function testLaBaseRefuseUnThemeInconnu(): void
    {
        $this->expectException(DriverException::class);

        $this->connexion()->executeStatement("INSERT INTO preference_utilisateur (utilisateur_code, theme) VALUES ('camille-cp', 'violet')");
    }

    public function testLaBaseRefuseUnUtilisateurInconnu(): void
    {
        $this->expectException(ForeignKeyConstraintViolationException::class);

        $this->connexion()->executeStatement("INSERT INTO preference_utilisateur (utilisateur_code, theme) VALUES ('fantome', 'clair')");
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
