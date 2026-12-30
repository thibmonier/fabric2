<?php

declare(strict_types=1);

namespace App\Tests\Unit\Outils;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

// Technique 1 : sans consommateur de `scheduler_default`, l'import Float de 06:00 n'a jamais lieu (dev, démonstration, recette).
final class WorkerSchedulerTest extends TestCase
{
    public function testLeWorkerDeComposeConsommeLeSchedulerEtLaFileAsync(): void
    {
        /** @var array{services: array{worker: array{command: list<string>}}} $compose */
        $compose = Yaml::parseFile(\dirname(__DIR__, 3) . '/compose.yaml');
        $commande = $compose['services']['worker']['command'];

        self::assertContains('messenger:consume', $commande);
        self::assertContains('scheduler_default', $commande);
        self::assertContains('async', $commande);
    }

    public function testLeConteneurDeDemonstrationConsommeLeSchedulerEtLaFileAsync(): void
    {
        $script = file_get_contents(\dirname(__DIR__, 3) . '/docker/demarrer-demo.sh');

        self::assertIsString($script);
        self::assertMatchesRegularExpression('/messenger:consume\s+[^\n]*\bscheduler_default\b/', $script);
        self::assertMatchesRegularExpression('/messenger:consume\s+[^\n]*\basync\b/', $script);
    }

    /** @return iterable<string, array{string}> */
    public static function fichiersDeDemarrage(): iterable
    {
        yield 'railway' => ['.railway/railway.ts'];
    }

    #[DataProvider('fichiersDeDemarrage')]
    public function testRailwayLanceLeScriptQuiPorteLeWorker(string $fichier): void
    {
        $contenu = file_get_contents(\dirname(__DIR__, 3) . '/' . $fichier);

        self::assertIsString($contenu);
        self::assertStringContainsString('docker/demarrer-demo.sh', $contenu);
    }
}
