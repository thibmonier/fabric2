<?php

declare(strict_types=1);

namespace App\Tests\Integration\Presentation;

use App\Projet\Application\MargePerdue\MargePerdue;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

// US-059, décision du PO du 02/01/2027 : coûts masqués, la tuile « Marge perdue » de l'accueil du directeur reste à sa place et dit « Masquée », sans montant (comme Finance).
final class AccueilMargePerdueMasqueeTest extends KernelTestCase
{
    public function testCoutsMasquesLaTuileResteAvecLaMentionMasqueeEtSansMontant(): void
    {
        $tuile = $this->rendre(false)->filter('[data-kpi=marge-perdue]');

        self::assertCount(1, $tuile);
        self::assertStringContainsString('Marge perdue', $tuile->text());
        self::assertStringContainsString('Masquée', $tuile->text());
        self::assertStringContainsString('Coûts masqués', $tuile->text());
        self::assertCount(0, $tuile->filter('.kpi__valeur'));
        self::assertStringNotContainsString('€', $tuile->text());
        self::assertCount(0, $tuile->filter('a'), 'Pas de lien vers une liste qui révélerait les coûts.');
    }

    public function testUnMontantDeDouzeMilleEurosSEcritEnKiloEuros(): void
    {
        self::bootKernel();
        $html = self::getContainer()->get(Environment::class)->render('accueil/_kpi_marge_perdue.html.twig', ['coutsVisibles' => true, 'margePerdue' => new MargePerdue('12000.00', 1, 0)]);

        self::assertSame('−12,0 k€', (new Crawler($html))->filter('.kpi__valeur')->text());
    }

    private function rendre(bool $coutsVisibles): Crawler
    {
        self::bootKernel();
        $html = self::getContainer()->get(Environment::class)->render('accueil/_kpi_marge_perdue.html.twig', ['coutsVisibles' => $coutsVisibles, 'margePerdue' => null]);

        return new Crawler($html);
    }
}
