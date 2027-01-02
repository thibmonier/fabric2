<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Domain;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\SourceInconnue;
use PHPUnit\Framework\TestCase;

// Audit sécurité s9 : une saisie reprise dans un message d'erreur est bornée.
final class MessagesBornesTest extends TestCase
{
    public function testLeTypeInconnuRepriDansLeMessageEstBorne(): void
    {
        $message = FichierInvalide::typeInconnu(str_repeat('é', 10_000))->getMessage();

        self::assertLessThan(150, mb_strlen($message));
        self::assertStringContainsString('…', $message);
    }

    public function testLeCodeDeSourceInconnuRepriDansLeMessageEstBorne(): void
    {
        $message = SourceInconnue::pourCode(str_repeat('x', 10_000))->getMessage();

        self::assertLessThan(150, mb_strlen($message));
        self::assertStringContainsString('…', $message);
    }

    public function testUneSaisieCourteReste(): void
    {
        self::assertSame('Type d\'objet inconnu : « planetes ».', FichierInvalide::typeInconnu('planetes')->getMessage());
    }
}
