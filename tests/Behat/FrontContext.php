<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Étapes de US-027 : fondations du front, vérifiées sur le HTML et les feuilles de style servis (sans exécuter de JavaScript).
final readonly class FrontContext implements Context
{
    public function __construct(private Navigateur $navigateur) {}

    #[Then('la police :famille est déclarée par les feuilles de style de la page')]
    public function laPoliceEstDeclaree(string $famille): void
    {
        $declaration = $this->declarationDePolice($famille);

        Verifier::vrai(null !== $declaration, \sprintf('Aucun @font-face « %s » dans les feuilles de style.', $famille));
        Verifier::vrai(str_contains((string) $declaration, 'font-display: swap'), '@font-face doit utiliser font-display: swap.');
    }

    #[Then('le fichier de police déclaré est servi par l\'application')]
    public function leFichierDePoliceEstServi(): void
    {
        $declaration = (string) $this->declarationDePolice('Plus Jakarta Sans');
        Verifier::egal(1, preg_match('~url\(["\']?(/[^"\')]+\.woff2)["\']?\)~', $declaration, $m), 'URL woff2 locale attendue.');

        $this->navigateur->appeler('GET', $m[1]);
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut du fichier de police.');
    }

    #[Then('la page charge les modules JavaScript avec le nonce de la CSP')]
    public function laPageChargeLesModules(): void
    {
        $html = (string) $this->navigateur->reponse()->getContent();
        $csp = (string) $this->navigateur->reponse()->headers->get('Content-Security-Policy');
        Verifier::egal(1, preg_match("~'nonce-([^']+)'~", $csp, $nonce), 'Nonce dans la CSP.');

        Verifier::vrai(str_contains($html, '<script type="importmap" nonce="' . $nonce[1] . '">'), 'importmap avec le nonce de la CSP.');
        Verifier::vrai(str_contains($html, 'nonce="' . $nonce[1] . '">import \'app\''), 'Module « app » importé avec le nonce.');
    }

    #[Then('le module Turbo est déclaré dans la carte d\'import')]
    public function leModuleTurboEstDeclare(): void
    {
        Verifier::vrai(str_contains((string) $this->navigateur->reponse()->getContent(), '"@hotwired/turbo"'), 'Turbo dans l\'importmap.');
    }

    #[Then('le formulaire :action porte data-turbo="false"')]
    public function leFormulairePorteDataTurbo(string $action): void
    {
        $formulaires = $this->navigateur->client()->getCrawler()->filter(\sprintf('form[action="%s"]', $action));

        Verifier::vrai($formulaires->count() > 0, \sprintf('Formulaire « %s » absent.', $action));
        Verifier::egal('false', $formulaires->first()->attr('data-turbo'), 'data-turbo du formulaire.');
    }

    #[Then('le formulaire de déconnexion porte data-turbo="false"')]
    public function leFormulaireDeDeconnexionPorteDataTurbo(): void
    {
        $this->leFormulairePorteDataTurbo('/deconnexion');
    }

    #[Then('la page ne contient aucun attribut style')]
    public function laPageNeContientAucunAttributStyle(): void
    {
        Verifier::egal(0, preg_match('~<[^>]+\sstyle\s*=~i', (string) $this->navigateur->reponse()->getContent()), 'Attribut style dans le HTML.');
    }

    #[Then('le script de l\'application neutralise la feuille de style de la barre de progression Turbo')]
    public function leScriptNeutraliseLaBarre(): void
    {
        $this->navigateur->appeler('GET', '/assets/app.js');
        Verifier::vrai(str_contains((string) $this->navigateur->reponse()->getContent(), 'installStylesheetElement'), 'installStylesheetElement neutralisé.');
    }

    #[Then('les feuilles de style de la page stylent la barre de progression Turbo')]
    public function lesFeuillesStylentLaBarre(): void
    {
        Verifier::vrai(str_contains($this->toutesLesFeuilles(), '.turbo-progress-bar'), 'Style de .turbo-progress-bar.');
    }

    private function declarationDePolice(string $famille): ?string
    {
        foreach ($this->blocsFontFace($this->toutesLesFeuilles()) as $bloc) {
            if (str_contains($bloc, $famille)) {
                return $bloc;
            }
        }

        return null;
    }

    /** @return list<string> */
    private function blocsFontFace(string $css): array
    {
        preg_match_all('~@font-face\s*\{[^}]*\}~', $css, $m);

        return $m[0];
    }

    // Concatène les feuilles liées par la page et, récursivement, leurs @import (le découpage par composant passe par @import).
    private function toutesLesFeuilles(): string
    {
        $liens = $this->navigateur->client()->getCrawler()->filter('link[rel="stylesheet"]')->each(static fn($n) => (string) $n->attr('href'));
        $vus = [];
        $css = '';
        $file = $liens;
        while (null !== ($url = array_shift($file))) {
            if (isset($vus[$url])) {
                continue;
            }
            $vus[$url] = true;
            $this->navigateur->appeler('GET', $url);
            $contenu = (string) ($this->navigateur->reponse()->getContent() ?: $this->contenuBinaire());
            $css .= $contenu . "\n";
            preg_match_all('~@import\s+(?:url\()?["\']?(/[^"\')]+)["\']?\)?~', $contenu, $imports);
            array_push($file, ...$imports[1]);
        }

        return $css;
    }

    private function contenuBinaire(): string
    {
        $reponse = $this->navigateur->reponse();

        return $reponse instanceof BinaryFileResponse ? (string) file_get_contents($reponse->getFile()->getPathname()) : '';
    }
}
