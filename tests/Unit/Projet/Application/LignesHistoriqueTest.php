<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\ResteAFaire\LignesHistorique;
use App\Projet\Domain\ResteAFaire;
use PHPUnit\Framework\TestCase;

// US-034 : une saisie du même jour et du même auteur que la précédente indique la valeur qu'elle remplace.
final class LignesHistoriqueTest extends TestCase
{
    public function testLaSecondeSaisieDuMemeJourIndiqueLaValeurRemplacee(): void
    {
        $lignes = LignesHistorique::depuis([
            $this->saisie('42.50', '2026-01-18T15:00:00+01:00'),
            $this->saisie('28.00', '2026-01-18T09:00:00+01:00'),
            $this->saisie('29.00', '2026-01-11T09:00:00+01:00'),
        ]);

        self::assertSame('28.00', $lignes[0]->remplace);
        self::assertNull($lignes[1]->remplace, 'La première saisie du jour ne remplace rien.');
        self::assertNull($lignes[2]->remplace);
        self::assertSame('42.50', $lignes[0]->saisie->jours);
    }

    public function testUnAutreAuteurOuUnAutreJourNeRemplacePas(): void
    {
        $lignes = LignesHistorique::depuis([
            $this->saisie('10.00', '2026-01-18T15:00:00+01:00', 'alex-cp'),
            $this->saisie('20.00', '2026-01-18T09:00:00+01:00', 'camille-cp'),
            $this->saisie('30.00', '2026-01-17T23:30:00+00:00', 'alex-cp'),
        ]);

        self::assertNull($lignes[0]->remplace);
        self::assertNull($lignes[1]->remplace);
    }

    public function testLeJourSeLitEnHeureDeParis(): void
    {
        // 23:30 UTC le 17 est 00:30 le 18 à Paris : même jour que la saisie de 09:00 le 18.
        $lignes = LignesHistorique::depuis([
            $this->saisie('10.00', '2026-01-18T09:00:00+01:00'),
            $this->saisie('20.00', '2026-01-17T23:30:00+00:00'),
        ]);

        self::assertSame('20.00', $lignes[0]->remplace);
    }

    public function testUneSaisieNeRemplaceQueLaPrecedenteDuMemeProfil(): void
    {
        $lignes = LignesHistorique::depuis([
            $this->saisie('10.00', '2026-01-18T15:00:00+01:00', profil: 'qa'),
            $this->saisie('20.00', '2026-01-18T12:00:00+01:00', profil: 'dev_back'),
            $this->saisie('30.00', '2026-01-18T09:00:00+01:00', profil: 'qa'),
        ]);

        self::assertSame('30.00', $lignes[0]->remplace, 'Le QA remplace le QA, pas le dév. back.');
        self::assertNull($lignes[1]->remplace);
    }

    public function testSansSaisieLHistoriqueEstVide(): void
    {
        self::assertSame([], LignesHistorique::depuis([]));
    }

    private function saisie(string $jours, string $quand, string $auteur = 'camille-cp', ?string $profil = null): ResteAFaire
    {
        return new ResteAFaire(uniqid('s', true), 'lot', $profil, $jours, null, $auteur, new \DateTimeImmutable($quand));
    }
}
