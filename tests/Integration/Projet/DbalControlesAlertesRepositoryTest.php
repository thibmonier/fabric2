<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Application\ControlerAlertes\ControlerAlertesHandler;
use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\ResultatControle;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-056 CA-1 (PostgreSQL réel) : le contrôle évalue tous les projets et enregistre une ligne ; le dernier réussi est celui de la surveillance.
final class DbalControlesAlertesRepositoryTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLeControleDeTousLesProjetsEstEnregistre(): void
    {
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $base->creerProjet();
        $base->creerProjet();

        $controle = self::getContainer()->get(ControlerAlertesHandler::class)();

        self::assertSame([ResultatControle::Reussi, 2, 0], [$controle->resultat, $controle->projetsEvalues, $controle->echecs]);
        $relu = $this->controles()->dernier();
        self::assertInstanceOf(ControleAlertes::class, $relu);
        self::assertEquals($controle, $relu);
        self::assertEquals($controle, $this->controles()->dernierReussi());
    }

    public function testLeDernierReussiIgnoreLesControlesPartielsPlusRecents(): void
    {
        $this->controles()->enregistrer(new ControleAlertes($this->controles()->identifiantSuivant(), new \DateTimeImmutable('2027-01-05T09:00:00+01:00'), new \DateTimeImmutable('2027-01-05T09:00:05+01:00'), 3, 0, ResultatControle::Reussi));
        $this->controles()->enregistrer(new ControleAlertes($this->controles()->identifiantSuivant(), new \DateTimeImmutable('2027-01-05T10:00:00+01:00'), new \DateTimeImmutable('2027-01-05T10:00:05+01:00'), 2, 1, ResultatControle::Partiel));

        self::assertSame(ResultatControle::Partiel, $this->controles()->dernier()?->resultat);
        self::assertSame(ResultatControle::Reussi, $this->controles()->dernierReussi()?->resultat);
    }

    public function testSansControleLaLectureEstNulle(): void
    {
        self::assertNull($this->controles()->dernier());
        self::assertNull($this->controles()->dernierReussi());
    }

    private function controles(): ControlesAlertesRepository
    {
        return self::getContainer()->get(ControlesAlertesRepository::class);
    }
}
