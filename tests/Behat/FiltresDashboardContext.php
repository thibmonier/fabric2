<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-058 : barre de filtres des trois dashboards. Toutes les phrases commencent par « sur les filtres ».
final class FiltresDashboardContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant par nom de client */
    private array $clients = [];
    /** @var array<string, string> identifiant par nom de projet */
    private array $projets = [];
    private ?int $statut = null;
    /** @var list<string> projets de l'écran lu en dernier */
    private array $ecran = [];
    /** @var array<string, mixed> */
    private array $api = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur les filtres, le projet :nom du client :client, de type :type, piloté par :chef, a :vendu jours vendus, :consomme consommés et :reste restants')]
    public function unProjet(string $nom, string $client, string $type, string $chef, string $vendu, string $consomme, string $reste): void
    {
        if (false === $this->connexion->fetchOne("SELECT 1 FROM cout_profil WHERE profil_code = 'dev'")) {
            $this->base->definirCoutProfil('dev', '300');
        }
        $this->clients[$client] ??= $this->base->creerClient($client);
        $projet = $this->base->creerProjet($chef, '100000', null, '60000', null, $this->clients[$client], $type);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $projet]);
        $lot = $this->base->creerLot($projet, $vendu);
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, $lot, HorlogeFigee::jour('-14 days'), $consomme);
        $this->connexion->insert('fait_quotidien_projet', ['projet_id' => $projet, 'jour' => HorlogeFigee::jour('-7 days'), 'consomme_jours' => $consomme, 'raf_jours' => $reste, 'statut_calcule' => 'complet', 'sante_calculee' => 'vert']);
        $this->projets[$nom] = $projet;
    }

    #[Given('sur les filtres, :nom de profil :profil est affecté :jours jours par semaine au projet :projet')]
    public function uneAffectation(string $nom, string $profil, string $jours, string $projet): void
    {
        $lundi = HorlogeFigee::relatif('monday this week')->modify('+1 week')->format('Y-m-d');
        $this->base->ajouterAffectation($this->projets[$projet] ?? throw new \RuntimeException('Projet inconnu.'), $this->base->creerCollaborateur($profil), $lundi, $jours);
    }

    #[When('sur les filtres, j\'ouvre :chemin')]
    public function jOuvre(string $chemin): void
    {
        $this->navigateur->appeler('GET', $this->resoudre($chemin));
        $this->statut = $this->navigateur->reponse()->getStatusCode();
        $noms = $this->textes('[data-dashboard-projet] [data-nom]');
        sort($noms);
        $this->ecran = $noms;
    }

    #[When('sur les filtres, j\'appelle :chemin')]
    public function jAppelle(string $chemin): void
    {
        $this->navigateur->appeler('GET', $this->resoudre($chemin));
        $this->statut = $this->navigateur->reponse()->getStatusCode();
        $this->api = 200 === $this->statut ? $this->navigateur->reponseJson() : [];
    }

    #[Then('sur les filtres, la page répond :statut')]
    public function laPageRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statut, 'Statut de la réponse.');
    }

    #[Then('sur les filtres, la page dit que le filtre est inconnu et propose de réinitialiser')]
    public function leFiltreInconnuEstDit(): void
    {
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'La page s\'affiche.');
        $message = $this->page()->filter('[data-filtre-inconnu][role=alert]');
        Verifier::vrai($message->count() > 0 && str_contains($message->text(), 'inconnu'), 'Le message de filtre inconnu est annoncé.');
        Verifier::vrai($message->filter('a[data-reinitialiser]')->count() > 0, 'Lien « Réinitialiser les filtres ».');
    }

    #[Then('sur les filtres, le tableau des projets liste :projets')]
    public function leTableauListe(string $projets): void
    {
        $noms = $this->textes('[data-dashboard-projet] [data-nom]');
        sort($noms);
        Verifier::egal($projets, implode(', ', $noms), 'Projets du dashboard.');
    }

    #[Then('sur les filtres, le tableau de Finance liste :projets')]
    public function leTableauFinanceListe(string $projets): void
    {
        $noms = $this->textes('[data-finance-projet] [data-nom], [data-finance-projet] th a');
        sort($noms);
        Verifier::egal($projets, implode(', ', $noms), 'Projets de Finance.');
    }

    #[Then('sur les filtres, les filtres actifs sont :puces')]
    public function lesFiltresActifsSont(string $puces): void
    {
        Verifier::egal($puces, implode(', ', array_map(static fn(string $p): string => (string) preg_replace('/ ×$/u', '', $p), $this->textes('[data-filtres-actifs] li'))), 'Puces de filtres actifs.');
    }

    #[Then('sur les filtres, aucun filtre n\'est actif')]
    public function aucunFiltre(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-filtres-actifs] li')->count(), 'Aucune puce.');
    }

    #[Then('sur les filtres, le résumé dit :texte')]
    public function leResumeDit(string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-filtres-resume]'), $texte), 'Le résumé dit « ' . $texte . ' » (obtenu « ' . $this->texte('[data-filtres-resume]') . ' »).');
    }

    #[Then('sur les filtres, la période :periode est sélectionnée')]
    public function laPeriodeEstSelectionnee(string $periode): void
    {
        Verifier::egal($periode, $this->page()->filter('select[name=periode] option[selected]')->attr('value'), 'Période sélectionnée.');
    }

    #[Then('sur les filtres, le bloc « Aucun résultat pour ce filtre » propose de réinitialiser les filtres')]
    public function leBlocAucunResultat(): void
    {
        Verifier::vrai(str_contains($this->texte('[data-filtres-aucun-resultat]'), 'Aucun résultat pour ce filtre'), 'Le bloc le dit.');
        Verifier::vrai($this->page()->filter('[data-filtres-aucun-resultat] a[data-reinitialiser]')->count() > 0, 'Lien « Réinitialiser les filtres ».');
    }

    #[Then('sur les filtres, aucun chiffre n\'est affiché à la place des données')]
    public function aucunChiffre(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-dashboard-projet], [data-dashboard-graphique] [data-controller=graphique]')->count(), 'Ni ligne, ni graphique.');
    }

    #[Then('sur les filtres, l\'écran et l\'API donnent les mêmes projets')]
    public function memesProjets(): void
    {
        $projets = $this->api['projets'] ?? [];
        \assert(\is_array($projets));
        $api = array_map(static fn(mixed $p): string => \is_array($p) && \is_string($p['nom'] ?? null) ? $p['nom'] : '', $projets);
        sort($api);
        // L'écran a été lu avant l'appel de l'API : ses noms sont retenus dans $ecran.
        Verifier::egal(implode(', ', $this->ecran), implode(', ', $api), 'Mêmes projets sur l\'écran et dans l\'API.');
    }

    private function resoudre(string $chemin): string
    {
        return (string) preg_replace_callback('/\{client:([^}]+)\}/', fn(array $m): string => $this->clients[$m[1]] ?? throw new \RuntimeException('Client inconnu.'), $chemin);
    }

    private function page(): Crawler
    {
        return new Crawler($this->navigateur->reponse()->getContent() ?: '');
    }

    /** @return list<string> */
    private function textes(string $selecteur): array
    {
        return $this->page()->filter($selecteur)->each(static fn(Crawler $n): string => trim((string) preg_replace('/\s+/u', ' ', $n->text())));
    }

    private function texte(string $selecteur): string
    {
        $noeud = $this->page()->filter($selecteur);
        Verifier::vrai($noeud->count() > 0, 'Élément ' . $selecteur . ' présent.');

        return trim((string) preg_replace('/\s+/u', ' ', $noeud->first()->text()));
    }
}
