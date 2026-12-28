<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\ProjetLecture;
use App\Shared\Domain\PerimetreProjets;
use PHPUnit\Framework\TestCase;

final class HandlersTest extends TestCase
{
    public function testVoirUnProjetInconnuEstUneErreurMetier(): void
    {
        $lecture = new class implements ProjetLecture {
            public function lister(PerimetreProjets $perimetre, ColonneTri $tri, bool $descendant, ?string $recherche = null): array
            {
                return [];
            }

            public function trouver(string $id): ?ProjetConsomme
            {
                return 'connu' === $id ? new ProjetConsomme('connu', 'c', 'n', 'k', 'regie', 'u', '0.00') : null;
            }
        };
        $voir = new VoirProjetHandler($lecture);

        self::assertSame('connu', $voir('connu')->id);
        $this->expectException(ProjetInconnu::class);
        $voir('inconnu');
    }
}
