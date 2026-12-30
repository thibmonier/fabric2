<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Projet\Infrastructure\Doctrine\DbalTempsSemaineLecture;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// « Temps saisis » : temps du lundi au dimanche contre les jours affectés fermes de la même semaine, sur PostgreSQL réel.
final class DbalTempsSemaineLectureTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLesTempsDeLaSemaineSontComparesAuxAffectationsFermes(): void
    {
        self::bootKernel();
        $connexion = self::getContainer()->get(Connection::class);
        $base = new BaseProjets($connexion);
        $projet = $base->creerProjet();
        $vide = $base->creerProjet();
        $personne = $base->creerCollaborateur('dev');
        $base->ajouterTempsDe($personne, $projet, null, '2026-12-21', '1');
        $base->ajouterTempsDe($personne, $projet, null, '2026-12-27', '0.5');
        $base->ajouterTempsDe($personne, $projet, null, '2026-12-28', '3');
        $base->ajouterAffectation($projet, $personne, '2026-12-21', '5');
        $base->ajouterAffectation($projet, $personne, '2026-12-21', '2', 'provisoire');
        $base->ajouterAffectation($projet, $personne, '2026-12-28', '5');

        $lignes = (new DbalTempsSemaineLecture($connexion))->parProjet([$projet, $vide], new \DateTimeImmutable('2026-12-21'));

        self::assertSame(['saisis' => '1.50', 'attendus' => '5.00'], $lignes[$projet]);
        self::assertSame(['saisis' => '0.00', 'attendus' => '0.00'], $lignes[$vide]);
    }
}
