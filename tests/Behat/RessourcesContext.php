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

// Étapes de US-046 : écran « Staffing et ressources » du directeur et parité écran/API.
// Toutes les phrases commencent par « sur les ressources » : elles ne se confondent pas avec celles des autres écrans.
final class RessourcesContext implements Context
{
    private readonly BaseProjets $base;
    private ?string $projet = null;
    /** @var array<string, string> */
    private array $personnes = [];
    /** @var array<string, mixed> */
    private array $api = [];
    private ?int $statutApi = null;
    private ?Crawler $ecran = null;
    private ?int $statutEcran = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur les ressources, :nom de profil :profil est libre')]
    public function estLibre(string $nom, string $profil): void
    {
        $this->creer($nom, $profil);
        $this->repere();
    }

    #[Given('sur les ressources, :nom de profil :profil est affecté :jours jours par semaine')]
    public function estAffecte(string $nom, string $profil, string $jours): void
    {
        $personne = $this->creer($nom, $profil);
        foreach (range(1, 12) as $semaine) {
            $this->base->ajouterAffectation($this->projet(), $personne, self::lundi($semaine), $jours);
        }
    }

    #[Given('sur les ressources, :nom de profil :profil est en congés en semaine :semaine')]
    public function estEnConges(string $nom, string $profil, int $semaine): void
    {
        $this->base->ajouterAbsence($this->creer($nom, $profil), self::lundi($semaine), '5');
        $this->repere();
    }

    #[Given('sur les ressources, :nom de profil :profil est sans aucune affectation importée')]
    public function estSansAffectation(string $nom, string $profil): void
    {
        $this->creer($nom, $profil);
    }

    #[Given('sur les ressources, un besoin de :jours jours par semaine de :profil sur la semaine :debut et la semaine :fin')]
    public function unBesoin(string $jours, string $profil, int $debut, int $fin): void
    {
        $this->base->ajouterBesoin($this->projet(), $profil, $jours, self::lundi($debut), self::lundi($fin));
    }

    #[When('sur les ressources, j\'ouvre l\'écran')]
    public function jOuvre(): void
    {
        $this->ouvrir('/staffing');
    }

    #[When('sur les ressources, j\'ouvre l\'écran avec le profil :profil et l\'horizon :horizon')]
    public function jOuvreAvecFiltre(string $profil, string $horizon): void
    {
        $this->ouvrir('/staffing?profil=' . $profil . '&horizon=' . $horizon);
    }

    #[When('sur les ressources, j\'appelle l\'API')]
    public function jAppelleLApi(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/bu/staffing');
        $this->statutApi = $this->navigateur->reponse()->getStatusCode();
        $this->api = 200 === $this->statutApi ? $this->navigateur->reponseJson() : [];
    }

    #[Then('sur les ressources, les tuiles :a, :b, :c et :d sont affichées')]
    public function lesTuiles(string $a, string $b, string $c, string $d): void
    {
        foreach ([$a, $b, $c, $d] as $tuile) {
            Verifier::egal(1, \count($this->page()->filter('[data-tuile=' . $tuile . ']')), 'Tuile ' . $tuile . '.');
        }
    }

    #[Then('sur les ressources, le graphique compte :nombre semaines')]
    public function leGraphiqueCompte(int $nombre): void
    {
        Verifier::egal($nombre, \count($this->page()->filter('[data-ressources-graphique] tbody tr')), 'Semaines du graphique.');
    }

    #[Then('sur les ressources, le graphique est « Non disponible »')]
    public function leGraphiqueEstAbsent(): void
    {
        Verifier::egal(1, \count($this->page()->filter('[data-ressources-graphique-vide]')), 'Graphique vide.');
        Verifier::vrai(str_contains($this->page()->filter('[data-ressources-graphique-vide]')->text(), 'Non disponible'), 'Le graphique dit « Non disponible ».');
    }

    #[Then('sur les ressources, la tuile :tuile affiche :texte')]
    public function laTuileAffiche(string $tuile, string $texte): void
    {
        Verifier::vrai(str_contains($this->tuile($tuile), $texte), 'La tuile ' . $tuile . ' dit « ' . $texte . ' » : ' . $this->tuile($tuile));
    }

    #[Then('sur les ressources, la tuile :tuile n\'affiche pas :texte')]
    public function laTuileNAffichePas(string $tuile, string $texte): void
    {
        Verifier::vrai(!str_contains($this->tuile($tuile), $texte), 'La tuile ' . $tuile . ' ne dit pas « ' . $texte . ' ».');
    }

    #[Then('sur les ressources, le profil :profil a un écart de :texte')]
    public function leProfilALEcart(string $profil, string $texte): void
    {
        $ligne = $this->page()->filter('[data-ressources-profils] [data-profil=' . $profil . '] [data-ecart]');
        Verifier::egal(1, \count($ligne), 'Ligne du profil ' . $profil . '.');
        Verifier::egal($texte, Verifier::texte(trim($ligne->text())), 'Écart du profil ' . $profil . '.');
    }

    #[Then('sur les ressources, :nom est :texte en semaine :semaine')]
    public function laPersonneEst(string $nom, string $texte, int $semaine): void
    {
        $cellule = $this->ligne($nom)->filter('td')->eq($semaine);
        Verifier::vrai(str_contains(Verifier::texte(trim((string) preg_replace('/\s+/u', ' ', $cellule->text()))), $texte), $nom . ' est « ' . $texte . ' » en semaine ' . $semaine . '.');
    }

    #[Then('sur les ressources, :nom est signalé :libelle au texte')]
    public function laPersonneEstSignalee(string $nom, string $libelle): void
    {
        Verifier::vrai(str_contains(mb_strtolower($this->ligne($nom)->text()), $libelle), $nom . ' est signalé « ' . $libelle . ' » au texte.');
    }

    #[Then('sur les ressources, la personne :nom n\'est pas listée')]
    public function laPersonneNEstPasListee(string $nom): void
    {
        Verifier::egal(0, \count($this->page()->filter('[data-ressources-personnes] tbody tr')->reduce(static fn(Crawler $l): bool => str_contains($l->text(), $nom))), $nom . ' n\'est pas listée.');
    }

    #[Then('sur les ressources, le profil :profil est sélectionné dans le filtre')]
    public function leProfilEstSelectionne(string $profil): void
    {
        Verifier::egal($profil, $this->page()->filter('select[name=profil] option[selected]')->attr('value'), 'Profil sélectionné.');
    }

    #[Then('sur les ressources, aucun motif d\'absence n\'est affiché')]
    public function aucunMotif(): void
    {
        $corps = mb_strtolower((string) $this->navigateur->reponse()->getContent());
        foreach (['motif', 'maladie', 'rtt'] as $interdit) {
            Verifier::vrai(!str_contains($corps, $interdit), 'Aucun « ' . $interdit . ' » dans la page.');
        }
    }

    #[Then('sur les ressources, l\'écran répond :statut')]
    public function lEcranRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statutEcran, 'Statut de l\'écran.');
    }

    #[Then('sur les ressources, l\'API répond :statut')]
    public function lApiRepond(int $statut): void
    {
        $this->statutApi ??= $this->appelerApi();
        Verifier::egal($statut, $this->statutApi, 'Statut de l\'API.');
    }

    #[Then('sur les ressources, le menu n\'a pas d\'entrée « Staffing et ressources »')]
    public function lePasDEntree(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
        Verifier::egal(0, \count($this->navigateur->client()->getCrawler()->filter('a[href="/staffing"]')), 'Aucun lien vers /staffing.');
    }

    #[Then('sur les ressources, l\'écran et l\'API donnent les mêmes personnes à traiter')]
    public function parite(): void
    {
        $personnes = $this->api['personnesATraiter'] ?? [];
        \assert(\is_array($personnes));
        Verifier::egal(\count($personnes), \count($this->page()->filter('[data-ressources-personnes] tbody tr')), 'Nombre de personnes à traiter.');
        foreach ($personnes as $personne) {
            \assert(\is_array($personne) && \is_string($personne['nom'] ?? null) && \is_array($personne['semaines'] ?? null));
            $premiere = $personne['semaines'][0] ?? [];
            \assert(\is_array($premiere));
            $attendu = match ($premiere['statut'] ?? null) {
                'libre' => 'Libre',
                'conges' => 'Congés',
                default => \is_string($premiere['taux'] ?? null) ? (string) (int) round((float) $premiere['taux']) . ' %' : '',
            };
            $cellule = trim((string) preg_replace('/\s+/u', ' ', $this->ligne($personne['nom'])->filter('td')->eq(1)->text()));
            Verifier::vrai(str_contains(Verifier::texte($cellule), $attendu), $personne['nom'] . ' : écran « ' . $cellule . ' », API « ' . $attendu . ' ».');
        }
    }

    private function appelerApi(): int
    {
        $this->navigateur->appeler('GET', '/api/v1/bu/staffing');

        return $this->navigateur->reponse()->getStatusCode();
    }

    private function ouvrir(string $adresse): void
    {
        $this->navigateur->appeler('GET', $adresse);
        $this->statutEcran = $this->navigateur->reponse()->getStatusCode();
        $this->ecran = 200 === $this->statutEcran ? $this->navigateur->client()->getCrawler() : null;
    }

    private function creer(string $nom, string $profil): string
    {
        $id = $this->base->creerCollaborateur($profil);
        $this->connexion->update('collaborateur', ['nom_affiche' => $nom], ['id' => $id]);

        return $this->personnes[$nom] = $id;
    }

    /** Une personne à 100 % toute l'année : elle garde le staffing « connu » (une personne libre n'est pas un import absent) sans être à traiter. */
    private function repere(): void
    {
        if (isset($this->personnes['Repère'])) {
            return;
        }
        $personne = $this->creer('Repère', 'repere');
        foreach (range(1, 52) as $semaine) {
            $this->base->ajouterAffectation($this->projet(), $personne, self::lundi($semaine), '5');
        }
    }

    private function projet(): string
    {
        return $this->projet ??= $this->base->creerProjet();
    }

    private function tuile(string $tuile): string
    {
        $noeud = $this->page()->filter('[data-tuile=' . $tuile . ']');
        Verifier::egal(1, \count($noeud), 'Tuile ' . $tuile . '.');

        return Verifier::texte(trim((string) preg_replace('/\s+/u', ' ', $noeud->text())));
    }

    private function ligne(string $nom): Crawler
    {
        $ligne = $this->page()->filter('[data-ressources-personnes] tbody tr')->reduce(static fn(Crawler $l): bool => str_contains($l->filter('th')->text(), $nom));
        Verifier::egal(1, \count($ligne), 'Ligne de ' . $nom . '.');

        return $ligne;
    }

    private function page(): Crawler
    {
        return $this->ecran ?? throw new \LogicException('Ouvrez d\'abord l\'écran Staffing et ressources.');
    }

    private static function lundi(int $decalage): string
    {
        return (HorlogeFigee::relatif('monday this week'))->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }
}
