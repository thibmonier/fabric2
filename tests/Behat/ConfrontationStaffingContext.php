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

// Étapes de US-061 : carte de confrontation du staffing prévu et du reste à faire (écran du staffing et rappel de la fiche), parité avec l'API.
final class ConfrontationStaffingContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];
    private string $courant = '';
    private ?string $lot = null;
    /** @var array<string, string> */
    private array $personnes = [];
    private ?Crawler $page = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur la confrontation, un projet :nom de :chef')]
    public function unProjet(string $nom, string $chef): void
    {
        $id = $this->base->creerProjet($chef);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $id]);
        $this->projets[$nom] = $id;
        $this->courant = '' === $this->courant ? $id : $this->courant;
    }

    #[Given('sur la confrontation, un reste à faire de :jours j')]
    public function unResteAFaire(string $jours): void
    {
        $this->lot = $this->base->creerLot($this->courant, $jours);
        $this->base->ajouterResteAFaire($this->lot, $jours);
    }

    #[Given('sur la confrontation, la fin prévue du projet est le :jour')]
    public function laFinPrevue(string $jour): void
    {
        $this->connexion->update('projet', ['fin_prevue' => self::iso($jour)], ['id' => $this->courant]);
    }

    #[Given('sur la confrontation, :nom de profil :profil est affecté :jours jours en :nature chaque semaine pendant :semaines semaines à partir du :debut')]
    public function estAffecte(string $nom, string $profil, string $jours, string $nature, int $semaines, string $debut): void
    {
        $lundi = new \DateTimeImmutable(self::iso($debut));
        foreach (range(0, $semaines - 1) as $rang) {
            $this->base->ajouterAffectation($this->courant, $this->personne($nom, $profil), $lundi->modify(\sprintf('+%d weeks', $rang))->format('Y-m-d'), $jours, $nature);
        }
    }

    #[When('sur la confrontation, le reste à faire saisi passe à :jours j')]
    public function leResteAFairePasseA(string $jours): void
    {
        $this->base->ajouterResteAFaire($this->lot ?? throw new \LogicException('Aucun lot.'), $jours, '2027-01-04T09:00:00+01:00');
    }

    #[When('sur la confrontation, j\'ouvre le staffing du projet')]
    public function jOuvreLeStaffing(): void
    {
        $this->ouvrir('/projets/' . $this->courant . '/staffing');
    }

    #[When('sur la confrontation, j\'ouvre le staffing du projet :nom')]
    public function jOuvreLeStaffingDe(string $nom): void
    {
        $this->ouvrir('/projets/' . ($this->projets[$nom] ?? '') . '/staffing');
    }

    #[When('sur la confrontation, j\'ouvre la fiche du projet')]
    public function jOuvreLaFiche(): void
    {
        $this->ouvrir('/projets/' . $this->courant);
    }

    #[When('sur la confrontation, j\'appelle l\'API du staffing du projet :nom')]
    public function jAppelleLApi(string $nom): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . ($this->projets[$nom] ?? '') . '/staffing');
    }

    #[Then('sur la confrontation, la carte dit :libelle avec :texte')]
    public function laCarteDit(string $libelle, string $texte): void
    {
        $kpi = $this->kpi($libelle);
        Verifier::vrai(str_contains(self::texte($kpi), $texte), 'La carte « ' . $libelle . ' » dit « ' . $texte . ' » : ' . self::texte($kpi));
    }

    #[Then('sur la confrontation, la carte :libelle ne dit pas :texte')]
    public function laCarteNeDitPas(string $libelle, string $texte): void
    {
        Verifier::vrai(!str_contains(self::texte($this->kpi($libelle)), $texte), 'La carte « ' . $libelle . ' » ne dit pas « ' . $texte . ' ».');
    }

    #[Then('sur la confrontation, la carte dit :texte')]
    public function laCarteDitSeul(string $texte): void
    {
        Verifier::vrai(str_contains(self::texte($this->carte()), $texte), 'La carte dit « ' . $texte . ' » : ' . self::texte($this->carte()));
    }

    #[Then('sur la confrontation, la carte n\'indique aucune date de fin')]
    public function aucuneDate(): void
    {
        Verifier::vrai(!str_contains(self::texte($this->kpi('Fin résultante')), 'Fin prévue'), 'Aucune date de fin inventée.');
    }

    #[Then('sur la confrontation, la carte renvoie vers la saisie du reste à faire')]
    public function renvoieVersLaSaisie(): void
    {
        Verifier::egal(1, \count($this->carte()->filter('a[href="/projets/' . $this->courant . '/reste-a-faire"]')), 'Lien vers la saisie du reste à faire.');
    }

    #[Then('sur la confrontation, la carte n\'affiche aucun écart ni aucune date de fin')]
    public function aucunEcart(): void
    {
        $texte = self::texte($this->carte());
        foreach (['non couverts', 'de marge', 'Fin prévue', ' 0 j'] as $interdit) {
            Verifier::vrai(!str_contains($texte, $interdit), 'La carte ne dit pas « ' . $interdit . ' » : ' . $texte);
        }
    }

    #[Then('sur la confrontation, l\'API donne les mêmes chiffres que l\'écran')]
    public function parite(): void
    {
        $ecran = $this->carte();
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->courant . '/staffing');
        $json = $this->navigateur->reponseJson();
        $ecart = $json['ecartResteAFaire'] ?? null;
        Verifier::egal(null === $ecart ? 'non-saisi' : 'saisi', 'non-saisi' === $ecran->attr('data-confrontation') ? 'non-saisi' : 'saisi', 'Reste à faire saisi : API et écran.');
        if (!\is_array($ecart)) {
            Verifier::egal(null, $json['dateFinResultante'] ?? null, 'Aucune date sans reste à faire.');

            return;
        }
        $jours = static fn(mixed $valeur): string => \App\Projet\Presentation\Web\JoursExtension::afficher(\is_string($valeur) ? $valeur : '0');
        Verifier::egal($jours($ecart['resteAFaire'] ?? null), $ecran->attr('data-reste-a-faire'), 'Reste à faire.');
        Verifier::egal($jours($ecart['ecartFerme'] ?? null), $ecran->attr('data-ecart-ferme'), 'Écart avec le ferme seul.');
        Verifier::egal($jours($ecart['ecartAvecProvisoire'] ?? null), $ecran->attr('data-ecart-provisoire'), 'Écart avec le provisoire.');
        $date = $json['dateFinResultante'] ?? null;
        Verifier::egal(\is_string($date) ? $date : '', (string) $ecran->attr('data-fin-resultante'), 'Date de fin résultante.');
    }

    #[Then('sur la confrontation, la fiche rappelle :texte')]
    public function laFicheRappelle(string $texte): void
    {
        $rappel = $this->page()->filter('[data-staffing-rappel]');
        Verifier::egal(1, \count($rappel), 'Rappel de la confrontation sur la fiche.');
        Verifier::vrai(str_contains(self::texte($rappel), $texte), 'Le rappel dit « ' . $texte . ' » : ' . self::texte($rappel));
    }

    #[Then('sur la confrontation, la fiche renvoie vers le staffing du projet')]
    public function laFicheRenvoie(): void
    {
        Verifier::vrai(\count($this->page()->filter('[data-staffing-rappel] a[href="/projets/' . $this->courant . '/staffing"]')) > 0, 'Lien du rappel vers le staffing.');
    }

    #[Then('sur la confrontation, l\'accès est refusé avec :statut')]
    public function lAccesEstRefuse(int $statut): void
    {
        Verifier::egal($statut, $this->navigateur->reponse()->getStatusCode(), 'Statut de la réponse.');
    }

    private function carte(): Crawler
    {
        $carte = $this->page()->filter('[data-confrontation]');
        Verifier::egal(1, \count($carte), 'Carte de confrontation.');

        return $carte;
    }

    private function kpi(string $libelle): Crawler
    {
        $noeuds = $this->carte()->filter('[data-confrontation-ligne]')->reduce(static fn(Crawler $n): bool => str_contains($n->text(), $libelle));
        Verifier::vrai(\count($noeuds) >= 1, 'Ligne « ' . $libelle . ' » de la carte.');

        return $noeuds->first();
    }

    private function ouvrir(string $chemin): void
    {
        $this->navigateur->appeler('GET', $chemin);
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
        return (string) preg_replace('/\s+/u', ' ', $noeud->text());
    }

    private static function iso(string $jjmmaaaa): string
    {
        return (\DateTimeImmutable::createFromFormat('!d/m/Y', $jjmmaaaa) ?: throw new \LogicException('Date invalide.'))->format('Y-m-d');
    }
}
