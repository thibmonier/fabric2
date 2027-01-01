<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Presentation\Cli;

use App\Integration\Presentation\Cli\VerifierConnecteursCommand;
use App\Shared\Domain\EtatSonde;
use App\Shared\Domain\ResultatSonde;
use App\Shared\Domain\SondeConnecteur;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

// US-043 : la commande n'affiche que le nom, l'état et la durée de chaque connecteur.
final class VerifierConnecteursCommandTest extends TestCase
{
    public function testChaqueConnecteurAfficheSonEtatEtLaCommandeReussitQuandTousRepondent(): void
    {
        [$code, $sortie] = $this->lancer([$this->sonde('Float', new ResultatSonde(EtatSonde::Joignable, null, 120)), $this->sonde('Anthropic', new ResultatSonde(EtatSonde::NonConfigure, null, 0))]);

        self::assertSame(Command::SUCCESS, $code);
        self::assertStringContainsString('Float', $sortie);
        self::assertStringContainsString('joignable', $sortie);
        self::assertStringContainsString('120 ms', $sortie);
        self::assertStringContainsString('Anthropic', $sortie);
        self::assertStringContainsString('non configuré', $sortie);
    }

    public function testUnConnecteurRefuseOuInjoignableFaitEchouerLaCommande(): void
    {
        [$code, $sortie] = $this->lancer([$this->sonde('Float', new ResultatSonde(EtatSonde::Refuse, 401, 80))]);

        self::assertSame(Command::FAILURE, $code);
        self::assertStringContainsString('refusé (401)', $sortie);
    }

    public function testUnRefusDeFacturationAUnCodeDeSortiePropre(): void
    {
        [$code, $sortie] = $this->lancer([$this->sonde('Anthropic', new ResultatSonde(EtatSonde::RefuseFacturation, 400, 90))]);

        self::assertSame(2, $code);
        self::assertStringContainsString('refusé : facturation', $sortie);
        self::assertStringNotContainsString('injoignable', $sortie);
    }

    /**
     * @param list<SondeConnecteur> $sondes
     *
     * @return array{int, string}
     */
    private function lancer(array $sondes): array
    {
        $application = new Application();
        $application->addCommand(new VerifierConnecteursCommand($sondes));
        $testeur = new CommandTester($application->find('app:verifier-connecteurs'));
        $code = $testeur->execute([]);

        return [$code, $testeur->getDisplay()];
    }

    private function sonde(string $nom, ResultatSonde $resultat): SondeConnecteur
    {
        return new class ($nom, $resultat) implements SondeConnecteur {
            public function __construct(private readonly string $nom, private readonly ResultatSonde $resultat) {}

            public function nom(): string
            {
                return $this->nom;
            }

            public function sonder(): ResultatSonde
            {
                return $this->resultat;
            }
        };
    }
}
