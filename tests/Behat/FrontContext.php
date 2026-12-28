<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

// Étapes de US-027 : fondations du front, vérifiées sur le HTML et les feuilles de style servis (sans exécuter de JavaScript).
final class FrontContext implements Context
{
    /** @var array<string, string>|null feuilles de la page, lues une fois : les requêtes suivantes remplacent le crawler. */
    private ?array $feuilles = null;

    public function __construct(private readonly Navigateur $navigateur) {}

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
        $url = self::capturer('~url\(["\']?(/[^"\')]+\.woff2)["\']?\)~', $declaration, 'URL woff2 locale attendue.');

        $this->navigateur->appeler('GET', $url);
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut du fichier de police.');
    }

    #[Then('la page charge les modules JavaScript avec le nonce de la CSP')]
    public function laPageChargeLesModules(): void
    {
        $html = (string) $this->navigateur->reponse()->getContent();
        $csp = (string) $this->navigateur->reponse()->headers->get('Content-Security-Policy');
        $nonce = self::capturer("~'nonce-([^']+)'~", $csp, 'Nonce dans la CSP.');

        Verifier::vrai(str_contains($html, '<script type="importmap" nonce="' . $nonce . '"'), 'importmap avec le nonce de la CSP.');
        Verifier::vrai(str_contains($html, '<script type="module" nonce="' . $nonce . '"'), 'Module « app » importé avec le nonce.');
    }

    #[Then('le module Turbo est déclaré dans la carte d\'import')]
    public function leModuleTurboEstDeclare(): void
    {
        Verifier::vrai(str_contains((string) $this->navigateur->reponse()->getContent(), '"@hotwired/turbo"'), 'Turbo dans l\'importmap.');
    }

    #[Then('le formulaire :action porte data-turbo="false"')]
    public function leFormulairePorteDataTurbo(string $action): void
    {
        $formulaires = $this->navigateur->client()->getCrawler()->filter(\sprintf('form[action^="%s"]', $action));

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
        $html = (string) $this->navigateur->reponse()->getContent();
        $this->toutesLesFeuilles();
        $this->navigateur->appeler('GET', self::capturer('~"app": "([^"]+)"~', $html, 'Module app dans l\'importmap.'));
        Verifier::vrai(str_contains($this->contenu(), '.turbo-progress-bar'), 'Injection du style de la barre Turbo neutralisée.');
    }

    #[Then('les feuilles de style de la page stylent la barre de progression Turbo')]
    public function lesFeuillesStylentLaBarre(): void
    {
        Verifier::vrai(str_contains(implode("\n", $this->toutesLesFeuilles()), '.turbo-progress-bar'), 'Style de .turbo-progress-bar.');
    }

    private function declarationDePolice(string $famille): ?string
    {
        foreach ($this->toutesLesFeuilles() as $url => $css) {
            foreach ($this->blocsFontFace($css) as $bloc) {
                if (str_contains($bloc, $famille)) {
                    // Les URL compilées par AssetMapper sont relatives à la feuille : on les rend absolues.
                    return (string) preg_replace_callback('~url\(["\']?(?!/)([^"\')]+)["\']?\)~', static fn(array $m): string => 'url("' . self::resoudre($url, $m[1]) . '")', $bloc);
                }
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

    private static function capturer(string $motif, string $texte, string $message): string
    {
        Verifier::egal(1, preg_match($motif, $texte, $m), $message);

        return $m[1] ?? '';
    }

    private static function resoudre(string $feuille, string $relative): string
    {
        $segments = explode('/', substr($feuille, 0, (int) strrpos($feuille, '/')));
        foreach (explode('/', $relative) as $segment) {
            '..' === $segment ? array_pop($segments) : $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    // Les feuilles liées par la page et, récursivement, leurs @import (le découpage par composant passe par @import).
    /** @return array<string, string> contenu des feuilles, indexé par URL */
    private function toutesLesFeuilles(): array
    {
        return $this->feuilles ??= $this->lireLesFeuilles();
    }

    /** @return array<string, string> */
    private function lireLesFeuilles(): array
    {
        $file = $this->navigateur->client()->getCrawler()->filter('link[rel="stylesheet"]')->each(static fn($n) => (string) $n->attr('href'));
        $feuilles = [];
        while (null !== ($url = array_shift($file))) {
            if (isset($feuilles[$url])) {
                continue;
            }
            $this->navigateur->appeler('GET', $url);
            $feuilles[$url] = $this->contenu();
            preg_match_all('~@import\s+(?:url\()?["\']?([^"\')]+)["\']?\)?~', $feuilles[$url], $imports);
            array_push($file, ...array_map(static fn(string $i): string => str_starts_with($i, '/') ? $i : self::resoudre($url, $i), $imports[1]));
        }

        return $feuilles;
    }

    // Les feuilles et scripts statiques sont servis en fichier (BinaryFileResponse), les feuilles compilées en contenu.
    private function contenu(): string
    {
        $reponse = $this->navigateur->reponse();

        return $reponse instanceof BinaryFileResponse ? (string) file_get_contents($reponse->getFile()->getPathname()) : (string) $reponse->getContent();
    }
}
