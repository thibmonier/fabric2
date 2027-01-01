<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Presentation\ContrasteWcag;
use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-022 : la carte graphique de la fiche projet lue dans le HTML rendu (tableau de données, options, thème).
final class GraphiquesContext implements Context
{
    private const string CARTE = 'section[aria-labelledby=titre-graphique-atterrissage]';

    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];

    public function __construct(private readonly Navigateur $navigateur, Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur la fiche graphique, un projet :nom de :chef avec trois semaines de temps et :reste j de reste à faire')]
    public function unProjetAvecTroisSemaines(string $nom, string $chef, string $reste): void
    {
        $projet = $this->base->creerProjet($chef, budgetJoursRevise: '135');
        $lot = $this->base->creerLot($projet, '135');
        foreach (['today -16 days', 'today -9 days', 'today'] as $jour) {
            $this->base->ajouterTemps($projet, $lot, (HorlogeFigee::relatif($jour))->format('Y-m-d'), '1');
        }
        $this->base->ajouterResteAFaire($lot, $reste, (HorlogeFigee::relatif('today -12 days'))->format('Y-m-d') . 'T09:00:00+01:00');
        $this->projets[$nom] = $projet;
    }

    #[Given('sur la fiche graphique, un projet :nom de :chef sans aucun temps')]
    public function unProjetSansTemps(string $nom, string $chef): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef);
    }

    #[When('sur la fiche graphique, j\'ouvre le projet :nom')]
    public function jOuvreLeProjet(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . ($this->projets[$nom] ?? throw new \LogicException('Projet inconnu : ' . $nom)));
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut de la fiche.');
    }

    #[When('sur la fiche graphique, j\'active l\'option :libelle')]
    public function jActiveLOption(string $libelle): void
    {
        $bouton = $this->carte()->filter('form[action="/preferences/graphiques"] button[role=switch]');
        Verifier::vrai(1 === \count($bouton) && str_contains($bouton->text(), $libelle), 'L\'option « ' . $libelle . ' » est proposée.');
        $this->navigateur->client()->submit($bouton->form());
        Verifier::vrai($this->navigateur->reponse()->isRedirect(), 'Le choix redirige vers la fiche.');
        $this->navigateur->client()->followRedirect();
    }

    #[Then('sur la fiche graphique, le graphique est clair')]
    public function leGraphiqueEstClair(): void
    {
        Verifier::egal(0, \count($this->page()->filter('[data-charts=dark]')), 'Aucune surface de graphique sombre.');
    }

    #[Then('sur la fiche graphique, le graphique est sombre')]
    public function leGraphiqueEstSombre(): void
    {
        Verifier::egal(1, \count($this->page()->filter(self::CARTE . '[data-charts=dark]')), 'La carte du graphique est sombre.');
    }

    #[Then('sur la fiche graphique, l\'option :libelle est proposée')]
    public function lOptionEstProposee(string $libelle): void
    {
        $bouton = $this->carte()->filter('form[action="/preferences/graphiques"] button[role=switch]');
        Verifier::vrai(1 === \count($bouton) && str_contains($bouton->text(), $libelle), 'L\'option « ' . $libelle . ' » est proposée.');
    }

    #[Then('sur la fiche graphique, le tableau de données porte toutes les valeurs du graphique')]
    public function leTableauPorteToutesLesValeurs(): void
    {
        $options = $this->options();
        $lignes = $this->carte()->filter('table tbody tr');
        Verifier::egal(\count($options['categories']), \count($lignes), 'Une ligne de tableau par point du graphique.');
        Verifier::egal(3, \count($options['series']), 'Consommé, atterrissage et budget.');
        foreach ($options['series'] as $serie) {
            Verifier::egal(\count($options['categories']), \count($serie['valeurs']), 'Une valeur par point pour ' . $serie['nom'] . '.');
        }
        $derniere = $lignes->last()->filter('td')->each(static fn(Crawler $n): string => trim($n->text()));
        Verifier::egal(['3,00', '13,00', '135,00'], $derniere, 'Dernier point du tableau : consommé, atterrissage, budget.');
    }

    #[Then('sur la fiche graphique, le tableau de données a une légende et des en-têtes de colonnes')]
    public function leTableauEstAccessible(): void
    {
        Verifier::egal(1, \count($this->carte()->filter('table caption')), 'Légende du tableau.');
        Verifier::egal(4, \count($this->carte()->filter('table thead th[scope=col]')), 'En-têtes de colonnes.');
        Verifier::vrai(\count($this->carte()->filter('table tbody th[scope=row]')) >= 1, 'En-têtes de lignes.');
    }

    #[Then('sur la fiche graphique, le contraste du tracé sur le fond est d\'au moins 3 pour 1 en graphiques clairs et sombres')]
    public function leContrasteDuTraceEstSuffisant(): void
    {
        foreach ([false, true] as $sombre) {
            $jetons = ContrasteWcag::jetonsGraphiques($sombre);
            foreach (['--chart-1', '--chart-2', '--chart-text-muted'] as $jeton) {
                $rapport = ContrasteWcag::rapport($jetons[$jeton], $jetons['--chart-surface']);
                Verifier::vrai($rapport >= 3.0, \sprintf('%s sur --chart-surface (%s) : %.2f:1.', $jeton, $sombre ? 'sombre' : 'clair', $rapport));
            }
        }
    }

    #[Then('sur la fiche graphique, le tableau de données est affiché dans le HTML sans JavaScript')]
    public function leTableauEstAfficheSansJavaScript(): void
    {
        $donnees = $this->carte()->filter('details[data-graphique-tableau]');
        Verifier::vrai(1 === \count($donnees) && null !== $donnees->attr('open'), 'Le tableau est dans un bloc ouvert dans le HTML.');
        Verifier::vrai(\count($donnees->filter('table tbody tr')) >= 1, 'Le tableau a des lignes sans exécuter de script.');
        Verifier::vrai(!str_contains($this->carte()->filter('table')->html(), 'data-controller'), 'Le tableau ne dépend pas du contrôleur JavaScript.');
    }

    #[Then('sur la fiche graphique, la carte est en état vide et dit qu\'aucun temps n\'est importé')]
    public function laCarteEstVide(): void
    {
        Verifier::vrai(str_contains($this->carte()->filter('.etat-vide')->text(), 'aucun temps'), 'L\'état vide dit pourquoi.');
        Verifier::egal(0, \count($this->carte()->filter('table')), 'Aucun tableau de chiffres inventés.');
    }

    /** @return array{categories: list<string>, series: list<array{nom: string, valeurs: list<?float>}>} */
    private function options(): array
    {
        $json = (string) $this->carte()->filter('figure[data-controller=graphique]')->attr('data-graphique-options-value');
        /** @var array{categories: list<string>, series: list<array{nom: string, valeurs: list<?float>}>} $options */
        $options = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return $options;
    }

    private function carte(): Crawler
    {
        return $this->page()->filter(self::CARTE);
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
