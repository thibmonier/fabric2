<?php

declare(strict_types=1);

namespace App\Tests\Integration\Shared\Presentation;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;

// US-030 : rendu des composants Twig anonymes de la charte (templates/components/).
final class ComposantsTwigTest extends KernelTestCase
{
    use InteractsWithTwigComponents;

    /** @return iterable<string, array{string, string, string}> */
    public static function etatsDeBadge(): iterable
    {
        yield 'critique' => ['critique', 'Critique', 'badge--critique'];
        yield 'à surveiller' => ['a_surveiller', 'À surveiller', 'badge--a-surveiller'];
        yield 'sous contrôle' => ['sous_controle', 'Sous contrôle', 'badge--sous-controle'];
    }

    #[DataProvider('etatsDeBadge')]
    public function testLeBadgeDitSonEtatParUneIconeEtUnTexte(string $etat, string $texte, string $classe): void
    {
        $html = (string) $this->renderTwigComponent('Badge', ['etat' => $etat]);

        self::assertStringContainsString($texte, $html);
        self::assertStringContainsString($classe, $html);
        self::assertStringContainsString('<svg', $html);
        self::assertStringContainsString('aria-hidden="true"', $html);
    }

    public function testUnEtatDeBadgeInconnuEstRefuse(): void
    {
        $this->expectException(\Throwable::class);

        $this->renderTwigComponent('Badge', ['etat' => 'violet']);
    }

    public function testUneCarteKpiSansValeurAfficheLeLibelleDAbsenceEtJamaisZero(): void
    {
        $html = (string) $this->renderTwigComponent('CarteKpi', ['libelle' => 'Atterrissage', 'valeur' => null, 'absence' => 'Non calculé : aucun reste à faire saisi']);

        self::assertStringContainsString('Non calculé : aucun reste à faire saisi', $html);
        self::assertDoesNotMatchRegularExpression('/>\s*0\s*</', $html);
        self::assertStringContainsString('kpi--absent', $html);
    }

    public function testUneCarteKpiAffichePasLeLibelleDAbsenceQuandLaValeurEstZero(): void
    {
        $html = (string) $this->renderTwigComponent('CarteKpi', ['libelle' => 'Reste', 'valeur' => '0 j', 'note' => 'Tout est consommé']);

        self::assertStringContainsString('0 j', $html);
        self::assertStringContainsString('Tout est consommé', $html);
        self::assertStringNotContainsString('kpi--absent', $html);
    }

    public function testLaCarteKpiPorteUneVariationEnBadge(): void
    {
        $html = (string) $this->renderTwigComponent('CarteKpi', ['libelle' => 'Atterrissage', 'valeur' => '360 j', 'variation' => '+12,5 %', 'etat' => 'critique']);

        self::assertStringContainsString('+12,5 %', $html);
        self::assertStringContainsString('badge--critique', $html);
    }

    public function testUneColonneTrieeDeclareAriaSortEtLaFlecheDeLaMaquette(): void
    {
        $html = (string) $this->renderTwigComponent('ColonneTri', ['libelle' => 'Dérive', 'href' => '/projets?tri=derive', 'sens' => 'descendant']);

        self::assertStringContainsString('aria-sort="descending"', $html);
        self::assertStringContainsString('▼', $html);
        self::assertStringContainsString('(tri décroissant actif)', $html);
        self::assertStringContainsString('scope="col"', $html);
    }

    public function testLaFlecheDeTriEstSepareeDuLibelleParUneMarge(): void
    {
        $css = (string) file_get_contents(\dirname(__DIR__, 4) . '/assets/styles/tableau.css');

        self::assertMatchesRegularExpression('~\.table-donnees__fleche\s*\{[^}]*margin-left:\s*4px~', $css);
    }

    public function testLeBadgeNeutreDitSonTexteSansCouleurDeStatut(): void
    {
        $html = (string) $this->renderTwigComponent('Badge', ['etat' => 'neutre', 'libelle' => 'Santé non calculée']);

        self::assertStringContainsString('badge--neutre', $html);
        self::assertStringContainsString('Santé non calculée', $html);
        self::assertStringNotContainsString('badge--critique', $html);
    }

    public function testUneColonneTrieeAscendanteUtiliseLaFlecheHaute(): void
    {
        $html = (string) $this->renderTwigComponent('ColonneTri', ['libelle' => 'Projet', 'href' => '/projets', 'sens' => 'ascendant']);

        self::assertStringContainsString('aria-sort="ascending"', $html);
        self::assertStringContainsString('▲', $html);
    }

    public function testUneColonneNonTrieeNePorteNiAriaSortNiFleche(): void
    {
        $html = (string) $this->renderTwigComponent('ColonneTri', ['libelle' => 'Prochain jalon', 'href' => '/projets?tri=jalon']);

        self::assertStringNotContainsString('aria-sort', $html);
        self::assertStringNotContainsString('▼', $html);
        self::assertStringContainsString('Prochain jalon', $html);
    }

    public function testUnBandeauEstAnnonceAuxLecteursDEcran(): void
    {
        $html = (string) $this->renderTwigComponent('Bandeau', ['titre' => 'Enregistré'], content: 'Le reste à faire est à jour.');

        self::assertStringContainsString('role="status"', $html);
        self::assertStringContainsString('Enregistré', $html);
        self::assertStringContainsString('Le reste à faire est à jour.', $html);
    }

    // Décision du PO du 02/01/2027 : seul un message qui change (confirmation, erreur) est annoncé ; un bandeau d'information ou d'attention présent au chargement ne l'est pas à chaque navigation.
    public function testUnBandeauStatiqueNEstPasAnnonceMaisUnRoleExpliciteEstGarde(): void
    {
        $info = (string) $this->renderTwigComponent('Bandeau', ['etat' => 'info', 'titre' => 'Comment lire'], content: 'Texte.');
        $attention = (string) $this->renderTwigComponent('Bandeau', ['etat' => 'attention'], content: 'Texte.');
        $erreur = (string) $this->renderTwigComponent('Bandeau', ['etat' => 'erreur', 'role' => 'alert'], content: 'Texte.');

        self::assertStringNotContainsString('role=', $info);
        self::assertStringNotContainsString('role=', $attention);
        self::assertStringContainsString('role="alert"', $erreur);
    }

    public function testLaCarteRendTitreSousTitreActionsEtContenu(): void
    {
        $html = (string) $this->renderTwigComponent('Carte', ['titre' => 'Lots', 'sousTitre' => 'Par lot'], content: 'Contenu', blocks: ['actions' => '<a href="/x">Agir</a>']);

        self::assertMatchesRegularExpression('~<h2[^>]*>\s*Lots\s*</h2>~', $html);
        self::assertStringContainsString('Par lot', $html);
        self::assertStringContainsString('<a href="/x">Agir</a>', $html);
        self::assertStringContainsString('Contenu', $html);
    }

    public function testLeTitreDePageEstUnH1AvecSousTitreEtActions(): void
    {
        $html = (string) $this->renderTwigComponent('TitrePage', ['titre' => 'Portail adhérents', 'sousTitre' => 'Mutuelle Armor'], blocks: ['actions' => '<a href="/p">Point</a>']);

        self::assertMatchesRegularExpression('~<h1[^>]*>\s*Portail adhérents~', $html);
        self::assertStringContainsString('Mutuelle Armor', $html);
        self::assertStringContainsString('<a href="/p">Point</a>', $html);
    }

    public function testLeTableauAUneLegendeAccessibleEtSonContenu(): void
    {
        $html = (string) $this->renderTwigComponent('Tableau', ['legende' => 'Projets, triés par dérive'], content: '<tbody><tr><th scope="row">A</th></tr></tbody>');

        self::assertStringContainsString('<caption', $html);
        self::assertStringContainsString('Projets, triés par dérive', $html);
        self::assertStringContainsString('<th scope="row">A</th>', $html);
    }

    public function testAucunComposantNeRendUnAttributStyle(): void
    {
        $rendus = [
            $this->renderTwigComponent('Badge', ['etat' => 'critique']),
            $this->renderTwigComponent('CarteKpi', ['libelle' => 'x', 'valeur' => '1']),
            $this->renderTwigComponent('Bandeau', ['titre' => 'x']),
            $this->renderTwigComponent('ColonneTri', ['libelle' => 'x', 'href' => '/', 'sens' => 'descendant']),
        ];

        foreach ($rendus as $html) {
            self::assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', (string) $html);
        }
    }
}
