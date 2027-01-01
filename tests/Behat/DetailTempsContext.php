<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Projet\Presentation\Web\JoursExtension;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-062 : sous-écran « Temps » de la fiche projet (Live Component DetailTempsLive), totaux, signalements des temps non saisis et parité avec l'API.
final class DetailTempsContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];
    /** @var array<string, string> lots du projet courant, par libellé */
    private array $lots = [];
    /** @var array<string, string> */
    private array $personnes = [];
    private string $courant = '';
    private string $decoupage = 'personne';
    private ?Crawler $page = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur le détail des temps, un projet :nom de :chef')]
    public function unProjet(string $nom, string $chef): void
    {
        $this->creer($nom, $chef);
    }

    #[Given('sur le détail des temps, un projet :nom de :chef sans aucun temps')]
    public function unProjetSansTemps(string $nom, string $chef): void
    {
        $this->creer($nom, $chef, false);
    }

    #[Given('sur le détail des temps, :nom de profil :profil a saisi :jours jours sur le lot :lot chaque semaine pendant :semaines semaines à partir du :debut')]
    public function aSaisi(string $nom, string $profil, string $jours, string $lot, int $semaines, string $debut): void
    {
        $this->lots[$lot] ??= $this->base->creerLot($this->courant, null, $lot);
        $lundi = new \DateTimeImmutable(self::iso($debut));
        foreach (range(0, $semaines - 1) as $rang) {
            $this->base->ajouterTempsDe($this->personne($nom, $profil), $this->courant, $this->lots[$lot], $lundi->modify(\sprintf('+%d weeks', $rang))->format('Y-m-d'), $jours);
        }
    }

    #[Given('sur le détail des temps, :nom de profil :profil est affectée :jours jours en :nature la semaine du :lundi sans aucun temps')]
    public function estAffectee(string $nom, string $profil, string $jours, string $nature, string $lundi): void
    {
        $this->base->ajouterAffectation($this->courant, $this->personne($nom, $profil), self::iso($lundi), $jours, $nature);
    }

    #[When('sur le détail des temps, j\'ouvre le détail du projet')]
    public function jOuvreLeDetail(): void
    {
        $this->ouvrir($this->courant, 'personne');
    }

    #[When('sur le détail des temps, j\'ouvre le détail du projet par :decoupage')]
    public function jOuvreLeDetailPar(string $decoupage): void
    {
        $this->ouvrir($this->courant, $decoupage);
    }

    #[When('sur le détail des temps, j\'ouvre le détail du projet :nom')]
    public function jOuvreLeDetailDe(string $nom): void
    {
        $this->courant = $this->projets[$nom] ?? throw new \LogicException('Projet inconnu : ' . $nom);
        $this->ouvrir($this->courant, 'personne');
    }

    #[When('sur le détail des temps, j\'ouvre la fiche du projet')]
    public function jOuvreLaFiche(): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->courant);
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le détail des temps, je choisis le découpage :decoupage')]
    public function jeChoisisLeDecoupage(string $decoupage): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->page(), '', ['decoupage' => $decoupage], 'DetailTempsLive');
        $this->page = $this->navigateur->client()->getCrawler();
        $this->decoupage = $decoupage;
    }

    #[When('sur le détail des temps, je choisis la période du :du au :au')]
    public function jeChoisisLaPeriode(string $du, string $au): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->page(), '', ['du' => $du, 'au' => $au], 'DetailTempsLive');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le détail des temps, j\'appelle l\'API du détail du projet :nom')]
    public function jAppelleLApi(string $nom): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . ($this->projets[$nom] ?? '') . '/temps');
    }

    #[Then('sur le détail des temps, le tableau compte :lignes lignes et :semaines semaines')]
    public function leTableauCompte(int $lignes, int $semaines): void
    {
        Verifier::egal($lignes, \count($this->page()->filter('[data-ligne]')), 'Lignes du tableau.');
        Verifier::egal($semaines, \count($this->page()->filter('thead [data-semaine]')), 'Semaines du tableau.');
    }

    #[Then('sur le détail des temps, la ligne :libelle totalise :total')]
    public function laLigneTotalise(string $libelle, string $total): void
    {
        $ligne = $this->page()->filter('[data-ligne="' . $libelle . '"]');
        Verifier::egal(1, \count($ligne), 'Ligne « ' . $libelle . ' ».');
        Verifier::egal($total, self::texte($ligne->filter('[data-total-ligne]')), 'Total de la ligne ' . $libelle . '.');
    }

    #[Then('sur le détail des temps, la semaine du :lundi totalise :total')]
    public function laSemaineTotalise(string $lundi, string $total): void
    {
        Verifier::vrai(str_starts_with(self::texte($this->page()->filter('[data-total-semaine="' . self::iso($lundi) . '"]')), $total), 'Total de la semaine du ' . $lundi . '.');
    }

    #[Then('sur le détail des temps, la semaine du :lundi compte :nombre signalement')]
    public function laSemaineCompte(string $lundi, int $nombre): void
    {
        Verifier::egal($nombre, (int) $this->page()->filter('[data-total-semaine="' . self::iso($lundi) . '"]')->attr('data-signalements'), 'Signalements de la semaine du ' . $lundi . '.');
        Verifier::vrai(str_contains(self::texte($this->page()->filter('[data-total-semaine="' . self::iso($lundi) . '"]')), $nombre . ' non saisi'), 'Le signalement est dit en texte.');
    }

    #[Then('sur le détail des temps, la cellule de :libelle la semaine du :lundi dit :texte')]
    public function laCelluleDit(string $libelle, string $lundi, string $texte): void
    {
        $cellule = $this->page()->filter('[data-ligne="' . $libelle . '"] [data-cellule="' . self::iso($lundi) . '"]');
        Verifier::egal(1, \count($cellule), 'Cellule de ' . $libelle . '.');
        Verifier::vrai(str_contains(self::texte($cellule), $texte), 'La cellule dit « ' . $texte . ' » : ' . self::texte($cellule));
    }

    #[Then('sur le détail des temps, le total général est :total')]
    public function leTotalGeneral(string $total): void
    {
        Verifier::egal($total, self::texte($this->page()->filter('[data-total-general]')), 'Total général.');
    }

    #[Then('sur le détail des temps, le total général est celui de la fiche projet')]
    public function leTotalEstCeluiDeLaFiche(): void
    {
        $ecran = self::texte($this->page()->filter('[data-total-general]'));
        $this->navigateur->appeler('GET', '/projets/' . $this->courant);
        $fiche = self::texte($this->navigateur->client()->getCrawler()->filter('[data-indicateur=consomme]'));
        Verifier::egal(self::nombre($fiche), self::nombre($ecran), 'Total du détail : ' . $ecran . ', consommé de la fiche : ' . $fiche . '.');
    }

    #[Then('sur le détail des temps, l\'écran dit :texte')]
    public function lEcranDit(string $texte): void
    {
        Verifier::vrai(str_contains(self::texte($this->page()->filter('[data-temps]')), $texte), 'L\'écran dit « ' . $texte . ' ».');
    }

    #[Then('sur le détail des temps, la fraîcheur de la source est affichée')]
    public function laFraicheur(): void
    {
        Verifier::egal(1, \count($this->page()->filter('[data-temps] [data-fraicheur]')), 'Mention de fraîcheur.');
    }

    #[Then('sur le détail des temps, aucun total n\'est affiché')]
    public function aucunTotal(): void
    {
        Verifier::egal(0, \count($this->page()->filter('[data-total-general]')), 'Total général affiché.');
    }

    #[Then('sur le détail des temps, l\'écran refuse avec :message')]
    public function lEcranRefuse(string $message): void
    {
        $erreurs = $this->page()->filter('[data-temps-erreurs][tabindex="-1"][data-focus-erreurs-target=resume]');
        Verifier::egal(1, \count($erreurs), 'Résumé d\'erreurs focalisable.');
        Verifier::vrai(str_contains(self::texte($erreurs), $message), 'Le résumé dit « ' . $message . ' » : ' . self::texte($erreurs));
    }

    #[Then('sur le détail des temps, l\'API donne le même tableau que l\'écran')]
    public function parite(): void
    {
        $ecran = $this->page();
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->courant . '/temps?decoupage=' . $this->decoupage . '&du=' . $ecran->filter('[data-temps]')->attr('data-du') . '&au=' . $ecran->filter('[data-temps]')->attr('data-au'));
        $json = $this->navigateur->reponseJson();
        $lignes = $json['lignes'] ?? null;
        Verifier::vrai(\is_array($lignes), 'L\'API renvoie des lignes.');
        $attendu = [];
        foreach (\is_array($lignes) ? $lignes : [] as $ligne) {
            \assert(\is_array($ligne));
            $attendu[] = [$ligne['libelle'] ?? '', \is_string($ligne['total'] ?? null) ? JoursExtension::afficher($ligne['total']) . ' j' : '–'];
        }
        $affiche = $ecran->filter('[data-ligne]')->each(static fn(Crawler $l): array => [(string) $l->attr('data-ligne'), self::texte($l->filter('[data-total-ligne]'))]);
        Verifier::egal($attendu, $affiche, 'Mêmes lignes et mêmes totaux : API et écran.');
        $general = $json['totalGeneral'] ?? null;
        Verifier::egal(\is_string($general) ? JoursExtension::afficher($general) . ' j' : '', \count($ecran->filter('[data-total-general]')) > 0 ? self::texte($ecran->filter('[data-total-general]')) : '', 'Total général : API et écran.');
        $signalements = array_map(static fn(mixed $s): int => \is_array($s) && \is_int($s['signalements'] ?? null) ? $s['signalements'] : -1, \is_array($json['semaines'] ?? null) ? $json['semaines'] : []);
        $affiches = $ecran->filter('[data-total-semaine]')->each(static fn(Crawler $c): int => (int) $c->attr('data-signalements'));
        Verifier::egal($signalements, $affiches, 'Signalements par semaine : API et écran.');
    }

    #[Then('sur le détail des temps, la fiche renvoie vers le détail des temps')]
    public function laFicheRenvoie(): void
    {
        Verifier::vrai(\count($this->page()->filter('a[data-sous-ecran="temps"][href="/projets/' . $this->courant . '/temps"]')) > 0, 'Lien vers le détail des temps.');
    }

    #[Then('sur le détail des temps, l\'accès est refusé avec :statut')]
    public function lAccesEstRefuse(int $statut): void
    {
        Verifier::egal($statut, $this->navigateur->reponse()->getStatusCode(), 'Statut de la réponse.');
    }

    private function creer(string $nom, string $chef, bool $courant = true): void
    {
        $id = $this->base->creerProjet($chef);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $id]);
        $this->projets[$nom] = $id;
        if ($courant && '' === $this->courant) {
            $this->courant = $id;
        }
        if (!$courant) {
            $this->courant = $id;
        }
    }

    private function ouvrir(string $projet, string $decoupage): void
    {
        $this->decoupage = $decoupage;
        $this->navigateur->appeler('GET', '/projets/' . $projet . '/temps' . ('personne' === $decoupage ? '' : '?decoupage=' . $decoupage));
        $this->page = $this->navigateur->client()->getCrawler();
    }

    private function personne(string $nom, string $profil): string
    {
        if (!isset($this->personnes[$nom])) {
            $id = $this->base->creerCollaborateur($profil);
            $this->connexion->update('collaborateur', ['nom_affiche' => $nom], ['id' => $id]);
            $this->personnes[$nom] = $id;
        }

        return $this->personnes[$nom];
    }

    private function page(): Crawler
    {
        return $this->page ?? throw new \LogicException('Aucun écran ouvert.');
    }

    private static function texte(Crawler $noeud): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $noeud->text()));
    }

    private static function nombre(string $texte): string
    {
        return rtrim(rtrim((string) preg_replace('/[^0-9,]/u', '', $texte), '0'), ',');
    }

    private static function iso(string $jjmmaaaa): string
    {
        return (\DateTimeImmutable::createFromFormat('!d/m/Y', $jjmmaaaa) ?: throw new \LogicException('Date invalide.'))->format('Y-m-d');
    }
}
