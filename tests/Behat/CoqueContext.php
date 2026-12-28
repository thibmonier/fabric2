<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-028 : la barre latérale est lue dans le HTML rendu par le serveur, sans exécuter de JavaScript.
final readonly class CoqueContext implements Context
{
    private const string NAV = 'nav[aria-label="Navigation principale"]';

    public function __construct(private Navigateur $navigateur) {}

    #[Then('la barre latérale propose les entrées :libelles')]
    public function laBarreProposeLesEntrees(string $libelles): void
    {
        Verifier::egal($this->liste($libelles), $this->textes(self::NAV . ' [data-menu-section="principale"] > li > a'), 'Entrées de la barre latérale.');
    }

    #[Then('chaque entrée de la barre latérale porte une icône')]
    public function chaqueEntreePorteUneIcone(): void
    {
        $liens = $this->navigateur->client()->getCrawler()->filter(self::NAV . ' li > a');
        Verifier::vrai($liens->count() > 0, 'Aucune entrée.');
        foreach ($liens as $lien) {
            $icones = (new Crawler($lien))->filter('svg[aria-hidden="true"]');
            Verifier::egal(1, $icones->count(), 'Icône décorative de « ' . trim($lien->textContent) . ' ».');
        }
    }

    #[Then('l\'entrée active de la barre latérale est :libelle')]
    public function lEntreeActiveEst(string $libelle): void
    {
        Verifier::egal([$libelle], $this->textes(self::NAV . ' a[aria-current="page"]'), 'Entrée active.');
    }

    #[Then('la section d\'administration de la barre latérale propose :libelles')]
    public function laSectionAdministrationPropose(string $libelles): void
    {
        Verifier::egal($this->liste($libelles), $this->textes(self::NAV . ' [data-menu-section="administration"] li > a'), 'Section d\'administration.');
    }

    #[Then('la barre latérale n\'a pas de section d\'administration')]
    public function laBarreNAPasDeSectionAdministration(): void
    {
        Verifier::egal(0, $this->navigateur->client()->getCrawler()->filter(self::NAV . ' [data-menu-section="administration"]')->count(), 'Section d\'administration.');
    }

    #[Then('la barre latérale ne propose pas :libelle')]
    public function laBarreNeProposePas(string $libelle): void
    {
        Verifier::vrai(!\in_array($libelle, $this->textes(self::NAV . ' li > a'), true), \sprintf('« %s » ne doit pas être proposé.', $libelle));
    }

    #[Then('la barre latérale passe au-dessus du contenu sous 800 px avec des cibles d\'au moins 44 px')]
    public function laBarreSeReplie(): void
    {
        $css = (string) file_get_contents(__DIR__ . '/../../assets/styles/coque.css');

        Verifier::egal(1, preg_match('/@media \(max-width: 800px\)\s*\{.*?\.coque__lien\s*\{[^}]*min-height:\s*var\(--target-min\)/s', $css), 'Repli sous 800 px avec cibles de 44 px.');
    }

    /** @return list<string> */
    private function textes(string $selecteur): array
    {
        return $this->navigateur->client()->getCrawler()->filter($selecteur)->each(static fn($n): string => trim($n->text()));
    }

    /** @return list<string> */
    private function liste(string $libelles): array
    {
        return array_map(trim(...), explode(',', $libelles));
    }
}
