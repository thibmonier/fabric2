<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure\Float;

use App\Integration\Domain\AffectationsFloat;
use App\Integration\Domain\JetonFloatRefuse;
use App\Integration\Infrastructure\Float\SelecteurAffectationsFloat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-024 : le client réel n'est actif que si le jeton existe ; sinon l'adaptateur simulé.
final class SelecteurAffectationsFloatTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function jetons(): iterable
    {
        yield 'jeton présent' => ['un-jeton', 'reel'];
        yield 'jeton absent' => ['', 'simule'];
        yield 'jeton blanc' => ['   ', 'simule'];
    }

    #[DataProvider('jetons')]
    public function testLeJetonDecideDeLAdaptateur(string $jeton, string $attendu): void
    {
        $reel = $this->port();
        $simule = $this->port();

        $selecteur = new SelecteurAffectationsFloat($reel, $simule, $jeton, 'dev');
        iterator_to_array($selecteur->allocations());

        self::assertSame('reel' === $attendu ? 1 : 0, $reel->appels);
        self::assertSame('simule' === $attendu ? 1 : 0, $simule->appels);
    }

    // Sécurité 1 : le jeu fictif n'est jamais écrit dans une base réelle ; en production sans jeton, l'import échoue proprement.
    #[DataProvider('environnementsSansSimule')]
    public function testSansJetonLeJeuFictifEstRefuseHorsDevTestDemo(string $environnement): void
    {
        $reel = $this->port();
        $simule = $this->port();
        $selecteur = new SelecteurAffectationsFloat($reel, $simule, '', $environnement);

        try {
            iterator_to_array($selecteur->allocations());
            self::fail('JetonFloatRefuse attendu.');
        } catch (JetonFloatRefuse $erreur) {
            self::assertStringContainsString('FLOAT_API_TOKEN', $erreur->getMessage());
        }
        self::assertSame(0, $simule->appels);
        self::assertSame(0, $reel->appels);
    }

    /** @return iterable<string, array{string}> */
    public static function environnementsSansSimule(): iterable
    {
        yield 'prod' => ['prod'];
        yield 'recette' => ['staging'];
        yield 'inconnu' => [''];
    }

    #[DataProvider('environnementsSimules')]
    public function testSansJetonLeSimuleResteDisponibleEnDevTestEtDemo(string $environnement): void
    {
        $simule = $this->port();
        iterator_to_array((new SelecteurAffectationsFloat($this->port(), $simule, '', $environnement))->allocations());

        self::assertSame(1, $simule->appels);
    }

    /** @return iterable<string, array{string}> */
    public static function environnementsSimules(): iterable
    {
        yield 'dev' => ['dev'];
        yield 'test' => ['test'];
        yield 'demo' => ['demo'];
    }

    public function testEnProductionAvecJetonLeClientReelEstUtilise(): void
    {
        $reel = $this->port();
        iterator_to_array((new SelecteurAffectationsFloat($reel, $this->port(), 'jeton', 'prod'))->allocations());

        self::assertSame(1, $reel->appels);
    }

    private function port(): PortFloatCompteur
    {
        return new PortFloatCompteur();
    }
}

final class PortFloatCompteur implements AffectationsFloat
{
    public int $appels = 0;

    public function allocations(): iterable
    {
        ++$this->appels;

        return [];
    }
}
