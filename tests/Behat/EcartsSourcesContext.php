<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-069 : écran « Écarts entre sources » et API. Toutes les phrases commencent par « sur les écarts entre sources » : elles ne se confondent pas avec celles des autres écrans.
final class EcartsSourcesContext implements Context
{
    private const array LISTES = ['planifié sans temps' => 'planifie_sans_temps', 'temps sans affectation' => 'temps_sans_affectation'];

    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    /** @var array<string, string> */
    private array $personnes = [];
    private ?int $statut = null;
    /** @var array<string, mixed> */
    private array $api = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur les écarts entre sources, un projet :nom')]
    public function unProjet(string $nom): void
    {
        $this->projets[$nom] = $this->base->creerProjet();
    }

    #[Given('sur les écarts entre sources, :personne est planifiée :jours jours fermes la semaine du :lundi sur :projet')]
    public function estPlanifiee(string $personne, string $jours, string $lundi, string $projet): void
    {
        $this->base->ajouterAffectation($this->projets[$projet], $this->personne($personne), self::iso($lundi), $jours);
    }

    #[Given('sur les écarts entre sources, :personne a saisi :jours jours le :jour sur :projet')]
    public function aSaisi(string $personne, string $jours, string $jour, string $projet): void
    {
        $this->base->ajouterTempsDe($this->personne($personne), $this->projets[$projet], null, self::iso($jour), $jours);
    }

    #[When('sur les écarts entre sources, j\'ouvre l\'écran')]
    public function jOuvreLEcran(): void
    {
        $this->ouvrir('/imports/ecarts');
    }

    #[When('sur les écarts entre sources, j\'appelle l\'API')]
    public function jAppelleLApi(): void
    {
        $this->ouvrir('/api/v1/integration/ecarts');
        $this->api = 200 === $this->statut ? $this->navigateur->reponseJson() : [];
    }

    #[Then('sur les écarts entre sources, la page répond :statut')]
    public function laPageRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statut, 'Statut de la réponse.');
    }

    #[Then('sur les écarts entre sources, la liste :liste compte :nombre écart(s)')]
    public function laListeCompte(string $liste, int $nombre): void
    {
        Verifier::egal($nombre, $this->page()->filter('[data-ecarts-liste=' . self::code($liste) . '] [data-ecart]')->count(), 'Écarts de la liste « ' . $liste . ' ».');
    }

    #[Then('sur les écarts entre sources, la liste :liste dit :texte')]
    public function laListeDit(string $liste, string $texte): void
    {
        $contenu = $this->texte('[data-ecarts-liste=' . self::code($liste) . '] [data-ecart]');
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('La ligne dit « %s » (obtenu « %s »).', $texte, $contenu));
    }

    #[Then('sur les écarts entre sources, l\'en-tête nomme la tolérance :texte')]
    public function lEnTeteNommeLaTolerance(string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-ecarts-tolerance]'), $texte), 'L\'en-tête nomme la tolérance « ' . $texte . ' ».');
    }

    #[Then('sur les écarts entre sources, l\'écran dit :texte')]
    public function lEcranDit(string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-ecarts]'), $texte), 'L\'écran dit « ' . $texte . ' ».');
    }

    #[Then('sur les écarts entre sources, l\'API donne les mêmes écarts que l\'écran')]
    public function lApiDonneLesMemesEcarts(): void
    {
        $ecran = $this->page();
        $this->jAppelleLApi();
        foreach (['planifiesSansTemps' => 'planifie_sans_temps', 'tempsSansAffectation' => 'temps_sans_affectation'] as $cle => $code) {
            $lignes = $this->api[$cle] ?? [];
            \assert(\is_array($lignes));
            Verifier::egal(\count($lignes), $ecran->filter('[data-ecarts-liste=' . $code . '] [data-ecart]')->count(), 'Écarts de « ' . $cle . ' » : écran et API.');
        }
        Verifier::egal('0.50', $this->api['tolerance'] ?? null, 'Tolérance de l\'API.');
    }

    private function personne(string $nom): string
    {
        return $this->personnes[$nom] ??= $this->base->creerCollaborateur('dev');
    }

    private static function code(string $liste): string
    {
        return self::LISTES[$liste] ?? throw new \LogicException('Liste inconnue : ' . $liste);
    }

    private static function iso(string $date): string
    {
        $jour = \DateTimeImmutable::createFromFormat('d/m/Y', $date);

        return false === $jour ? throw new \LogicException('Date attendue jj/mm/aaaa : ' . $date) : $jour->format('Y-m-d');
    }

    private function ouvrir(string $chemin): void
    {
        $this->navigateur->appeler('GET', $chemin);
        $this->statut = $this->navigateur->reponse()->getStatusCode();
    }

    private function page(): Crawler
    {
        return new Crawler($this->navigateur->reponse()->getContent() ?: '');
    }

    private function texte(string $selecteur): string
    {
        $noeud = $this->page()->filter($selecteur);
        Verifier::vrai($noeud->count() > 0, 'Élément ' . $selecteur . ' présent.');

        return trim((string) preg_replace('/\s+/u', ' ', $noeud->first()->text()));
    }
}
