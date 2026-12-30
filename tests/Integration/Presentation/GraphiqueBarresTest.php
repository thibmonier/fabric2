<?php

declare(strict_types=1);

namespace App\Tests\Integration\Presentation;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

// US-019 / TASK-240 : le composant Graphique en barres empilées ; le tableau de données est rendu par le serveur et dit les mêmes valeurs.
final class GraphiqueBarresTest extends KernelTestCase
{
    public function testLeTableauDonneLesMemesValeursQueLeGraphiqueEtLesComplements(): void
    {
        $page = $this->rendre($this->donnees());

        $entetes = array_map('trim', $page->filter('thead th')->each(static fn(Crawler $n): string => $n->text()));
        self::assertSame(['Semaine', 'Ferme (personnes)', 'Sans mission (personnes)', 'Intercontrat', 'Niveau'], $entetes);
        $lignes = $page->filter('tbody tr')->each(static fn(Crawler $l): array => array_map('trim', $l->filter('th, td')->each(static fn(Crawler $c): string => $c->text())));
        self::assertSame([['S1 · 4 janv.', '21', '2', '8,00 %', 'Normal'], ['S2 · 11 janv.', '0', '3', '12,50 %', 'À surveiller']], $lignes);
    }

    public function testLesBarresSontDesEntiersEtLesLignesRestentAuCentieme(): void
    {
        $lignes = $this->rendre(['type' => 'lignes', 'unite' => 'j', 'series' => [['nom' => 'Consommé', 'jeton' => '--chart-1', 'trait' => 'plein', 'valeurs' => [10.5, null]]], 'complements' => [], 'annotations' => []] + $this->donnees());

        self::assertSame('10,50', trim($lignes->filter('tbody tr')->eq(0)->filter('td')->eq(0)->text()));
        self::assertSame('non calculé', trim($lignes->filter('tbody tr')->eq(1)->filter('td')->eq(0)->text()));
    }

    public function testLesOptionsPartentVersLeControleurAvecLeTypeLesAnnotationsEtLesJetons(): void
    {
        $page = $this->rendre($this->donnees());

        /** @var array{type: string, annotations: list<string>, series: list<array{jeton: string, etiquette?: string, contour?: bool}>} $options */
        $options = json_decode((string) $page->filter('figure')->attr('data-graphique-options-value'), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('barres', $options['type']);
        self::assertSame(['8 %', '12,5 % · à surveiller'], $options['annotations']);
        self::assertSame('--chart-surface', $options['series'][0]['etiquette'] ?? null);
        self::assertTrue($options['series'][1]['contour'] ?? false);
    }

    // WCAG 1.1.1 : la zone où ECharts dessine est une image pour les lecteurs d'écran, nommée comme la légende (le tableau de données la détaille).
    public function testLaZoneDuGraphiqueEstUneImageNommee(): void
    {
        $zone = $this->rendre($this->donnees())->filter('[data-graphique-target=zone]');

        self::assertSame('img', $zone->attr('role'));
        self::assertSame('Activité sur 2 semaines, en personnes, du S1 · 4 janv. au S2 · 11 janv.', $zone->attr('aria-label'));
    }

    public function testLaLegendeDitLeTypeEtLaPlage(): void
    {
        $page = $this->rendre($this->donnees());

        self::assertStringContainsString('Activité sur 2 semaines, en personnes, du S1 · 4 janv. au S2 · 11 janv.', $page->filter('figcaption')->text());
    }

    /** @param array<string, mixed> $donnees */
    private function rendre(array $donnees): Crawler
    {
        self::bootKernel();
        $html = self::getContainer()->get(Environment::class)->createTemplate("{{ component('Graphique', donnees) }}")->render(['donnees' => $donnees]);

        return new Crawler($html);
    }

    /** @return array<string, mixed> */
    private function donnees(): array
    {
        return [
            'type' => 'barres',
            'titre' => 'Activité sur 2 semaines',
            'unite' => 'personnes',
            'enteteCategorie' => 'Semaine',
            'categories' => ['S1 · 4 janv.', 'S2 · 11 janv.'],
            'libelles' => ['S1 · 4 janv.', 'S2 · 11 janv.'],
            'annotations' => ['8 %', '12,5 % · à surveiller'],
            'series' => [
                ['nom' => 'Ferme', 'jeton' => '--chart-1', 'etiquette' => '--chart-surface', 'valeurs' => [21, 0]],
                ['nom' => 'Sans mission', 'jeton' => '--chart-neutral', 'contour' => true, 'valeurs' => [2, 3]],
            ],
            'complements' => [
                ['entete' => 'Intercontrat', 'valeurs' => ['8,00 %', '12,50 %']],
                ['entete' => 'Niveau', 'valeurs' => ['Normal', 'À surveiller']],
            ],
        ];
    }
}
