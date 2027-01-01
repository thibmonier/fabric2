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
use Doctrine\DBAL\ParameterType;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-019 : activité des 4 semaines suivantes et alertes de staffing sur l'accueil du directeur, parité écran/API.
// Toutes les phrases commencent par « sur l'activité » : elles ne se confondent pas avec celles des autres écrans.
final class ActiviteContext implements Context
{
    private readonly BaseProjets $base;
    private ?string $projet = null;
    /** @var array<int, list<string>> personnes déjà placées, par semaine */
    private array $occupees = [];
    /** @var list<string> */
    private array $personnes = [];
    /** @var array<string, mixed> */
    private array $api = [];
    private ?int $statutApi = null;
    private ?Crawler $ecran = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur l\'activité, :nombre personnes facturables')]
    public function desPersonnes(int $nombre): void
    {
        $this->personnes = array_map(fn(int $i): string => $this->base->creerCollaborateur('dev'), range(1, $nombre));
    }

    #[Given('sur l\'activité, une personne non facturable sans mission')]
    public function uneNonFacturable(): void
    {
        $id = $this->base->creerCollaborateur('support');
        $this->connexion->update('collaborateur', ['facturable' => false], ['id' => $id], ['facturable' => ParameterType::BOOLEAN]);
    }

    #[Given('sur l\'activité, :nombre personnes sont en ferme en semaine :semaine')]
    public function enFerme(int $nombre, int $semaine): void
    {
        $this->affecter($nombre, $semaine, '5', 'ferme');
    }

    #[Given('sur l\'activité, :nombre personnes sont en provisoire en semaine :semaine')]
    public function enProvisoire(int $nombre, int $semaine): void
    {
        $this->affecter($nombre, $semaine, '3', 'provisoire');
    }

    #[Given('sur l\'activité, :nombre personnes sont en congés en semaine :semaine')]
    public function enConges(int $nombre, int $semaine): void
    {
        foreach ($this->libres($nombre, $semaine) as $personne) {
            $this->base->ajouterAbsence($personne, self::lundi($semaine), '5');
            $this->occupees[$semaine][] = $personne;
        }
    }

    #[When('sur l\'activité, j\'ouvre l\'accueil du directeur')]
    public function jOuvre(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut de l\'accueil.');
        $this->ecran = $this->navigateur->client()->getCrawler();
    }

    #[When('sur l\'activité, j\'appelle l\'API')]
    public function jAppelleLApi(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/bu/activite?semaines=4');
        $this->statutApi = $this->navigateur->reponse()->getStatusCode();
        $this->api = 200 === $this->statutApi ? $this->navigateur->reponseJson() : [];
    }

    #[Then('sur l\'activité, la semaine :semaine affiche :ferme ferme, :provisoire provisoire, :conges en congés et :sans sans mission')]
    public function laSemaineAffiche(int $semaine, string $ferme, string $provisoire, string $conges, string $sans): void
    {
        Verifier::egal([$ferme, $provisoire, $conges, $sans], \array_slice($this->ligne($semaine), 1, 4), 'Effectifs de la semaine ' . $semaine . '.');
    }

    #[Then('sur l\'activité, la semaine :semaine affiche un taux de :taux, :niveau')]
    public function laSemaineAfficheUnTaux(int $semaine, string $taux, string $niveau): void
    {
        Verifier::egal([$taux, $niveau], \array_slice($this->ligne($semaine), 5, 2), 'Taux de la semaine ' . $semaine . '.');
    }

    #[Then('sur l\'activité, la semaine :semaine est signalée :niveau avec un libellé')]
    public function laSemaineEstSignalee(int $semaine, string $niveau): void
    {
        $numero = (int) (new \DateTimeImmutable(self::lundi($semaine)))->format('W');
        $alertes = $this->page()->filter('[data-alertes-staffing] li')->reduce(static fn(Crawler $n): bool => str_contains($n->text(), 'Semaine ' . $numero . ' '));
        Verifier::egal(1, \count($alertes), 'Une alerte pour la semaine ' . $semaine . '.');
        Verifier::vrai(str_contains($alertes->text(), $niveau), 'L\'alerte dit « ' . $niveau . ' ».');
    }

    #[Then('sur l\'activité, le tableau de données a :nombre lignes lisibles par un lecteur d\'écran')]
    public function leTableauEstAccessible(int $nombre): void
    {
        $tableau = $this->page()->filter('[data-activite] table');
        Verifier::egal(1, \count($tableau), 'Un tableau de données.');
        Verifier::egal($nombre, \count($tableau->filter('tbody tr th[scope=row]')), 'Lignes avec en-tête de ligne.');
        Verifier::vrai(\count($tableau->filter('caption')) > 0 || \count($tableau->filter('[aria-label]')) > 0 || \count($this->page()->filter('[data-activite] details summary')) > 0, 'Tableau légendé.');
    }

    #[Then('sur l\'activité, l\'accueil ne contient aucun motif d\'absence')]
    public function aucunMotif(): void
    {
        Verifier::vrai(!str_contains(mb_strtolower($this->page()->filter('[data-section=staffing]')->outerHtml()), 'motif'), 'Aucun motif dans la carte.');
        Verifier::vrai(!str_contains(mb_strtolower((string) $this->navigateur->reponse()->getContent()), 'motif'), 'Aucun motif dans la page.');
    }

    #[Then('sur l\'activité, l\'API répond :statut')]
    public function lApiRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statutApi, 'Statut de l\'API.');
    }

    #[Then('sur l\'activité, la réponse de l\'API ne contient aucun motif d\'absence')]
    public function laReponseSansMotif(): void
    {
        Verifier::vrai(!str_contains(mb_strtolower((string) $this->navigateur->reponse()->getContent()), 'motif'), 'Aucun motif dans l\'API.');
    }

    #[Then('sur l\'activité, l\'écran et l\'API donnent les mêmes effectifs, taux et niveaux')]
    public function parite(): void
    {
        $semaines = $this->api['semaines'] ?? [];
        \assert(\is_array($semaines));
        Verifier::egal(4, \count($semaines), 'Semaines de l\'API.');
        foreach ($semaines as $rang => $semaine) {
            \assert(\is_array($semaine));
            $ligne = $this->ligne($rang + 1);
            $taux = $semaine['tauxIntercontrat'] ?? null;
            $effectifs = array_map(static fn(mixed $v): string => \is_scalar($v) ? (string) $v : '', [$semaine['ferme'] ?? null, $semaine['provisoire'] ?? null, $semaine['conges'] ?? null, $semaine['sansMission'] ?? null]);
            $attendu = [...$effectifs, \is_string($taux) ? number_format((float) $taux, 2, ',', ' ') . ' %' : 'non calculé'];
            Verifier::egal($attendu, \array_slice($ligne, 1, 5), 'Semaine ' . ($rang + 1) . ' : écran et API.');
        }
    }

    #[Then('sur l\'activité, le KPI intercontrat affiche :texte')]
    public function leKpiAffiche(string $texte): void
    {
        Verifier::vrai(str_contains((string) preg_replace('/\s+/u', ' ', $this->page()->filter('[data-kpi=intercontrat]')->text()), $texte), 'Le KPI dit « ' . $texte . ' ».');
    }

    /** @return list<string> */
    private function ligne(int $semaine): array
    {
        $ligne = $this->page()->filter('[data-activite] tbody tr')->eq($semaine - 1);
        Verifier::egal(1, \count($ligne), 'La ligne de la semaine ' . $semaine . ' existe.');

        return array_map(static fn(string $c): string => trim((string) preg_replace('/\s+/u', ' ', $c)), $ligne->filter('th, td')->each(static fn(Crawler $c): string => $c->text()));
    }

    private function affecter(int $nombre, int $semaine, string $jours, string $nature): void
    {
        $this->projet ??= $this->base->creerProjet();
        foreach ($this->libres($nombre, $semaine) as $personne) {
            $this->base->ajouterAffectation($this->projet, $personne, self::lundi($semaine), $jours, $nature);
            $this->occupees[$semaine][] = $personne;
        }
    }

    /** @return list<string> */
    private function libres(int $nombre, int $semaine): array
    {
        $libres = array_values(array_diff($this->personnes, $this->occupees[$semaine] ?? []));

        return \array_slice($libres, 0, $nombre);
    }

    private function page(): Crawler
    {
        return $this->ecran ?? throw new \LogicException('Ouvrez d\'abord l\'accueil du directeur.');
    }

    private static function lundi(int $decalage): string
    {
        return (HorlogeFigee::relatif('monday this week'))->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }
}
