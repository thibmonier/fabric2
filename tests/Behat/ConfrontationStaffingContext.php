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

    #[Given('sur la confrontation, un reste à faire de :jours j pour le profil :profil')]
    public function unResteAFairePourLeProfil(string $jours, string $profil): void
    {
        $this->lot = $this->base->creerLot($this->courant, $jours);
        $this->base->ajouterResteAFaire($this->lot, $jours, profilCode: $profil);
    }

    #[Given('sur la confrontation, :nom est affecté :jours jours en :nature la semaine du :jour')]
    public function estAffecteUneSemaine(string $nom, string $jours, string $nature, string $jour): void
    {
        $this->base->ajouterAffectation($this->courant, $this->personnes[$nom] ?? throw new \LogicException('Personne inconnue : ' . $nom), self::iso($jour), $jours, $nature);
    }

    #[Given('sur la confrontation, :nom de profil :profil est affecté(e) :jours jours en :nature chaque semaine pendant :semaines semaines à partir du :debut')]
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

    #[Then('sur la confrontation, la ligne :libelle dit :a et :b')]
    public function laLigneDitDeuxFois(string $libelle, string $a, string $b): void
    {
        $this->laLigneDit($libelle, $a);
        $this->laLigneDit($libelle, $b);
    }

    #[Then('sur la confrontation, la ligne :libelle dit :texte')]
    public function laLigneDit(string $libelle, string $texte): void
    {
        Verifier::vrai(str_contains(self::texte($this->ligne($libelle)), $texte), 'La ligne « ' . $libelle . ' » dit « ' . $texte . ' » : ' . self::texte($this->ligne($libelle)));
    }

    #[Then('sur la confrontation, la ligne :libelle n\'indique aucune date de fin')]
    public function laLigneSansDate(string $libelle): void
    {
        Verifier::egal('', (string) $this->ligne($libelle)->attr('data-fin-resultante'), 'Aucune date inventée sur la ligne « ' . $libelle . ' ».');
    }

    #[Then('sur la confrontation, la ligne :libelle n\'est pas marquée « non couvert »')]
    public function laLigneNEstPasNonCouverte(string $libelle): void
    {
        Verifier::vrai(!str_contains(self::texte($this->ligne($libelle)), 'Non couvert'), 'La ligne « ' . $libelle . ' » n\'est pas non couverte.');
    }

    #[Then('sur la confrontation, la ligne :libelle renvoie vers la saisie par profil')]
    public function laLigneRenvoieVersLaSaisie(string $libelle): void
    {
        Verifier::egal(1, \count($this->ligne($libelle)->filter('a[href="/projets/' . $this->courant . '/reste-a-faire"]')), 'Lien vers la saisie par profil.');
    }

    #[Then('sur la confrontation, le tableau porte une ligne par profil puis une ligne :total')]
    public function leTableauPorteUneLigneParProfil(string $total): void
    {
        $libelles = $this->carte()->filter('table[data-confrontation-profils] tbody tr')->each(static fn(Crawler $l): string => trim($l->filter('th')->text()));
        Verifier::egal($total, end($libelles), 'Dernière ligne du tableau.');
        Verifier::vrai(\count($libelles) >= 2 && \count($this->carte()->filter('tr[data-profil]')) === \count($libelles) - 1 - \count($this->carte()->filter('tr[data-non-ventile]')), 'Une ligne par profil.');
    }

    #[Then('sur la confrontation, la ligne :libelle porte :ferme de ferme, :provisoire de provisoire et un écart de :ecart')]
    public function laLignePorte(string $libelle, string $ferme, string $provisoire, string $ecart): void
    {
        $ligne = $this->ligne($libelle);
        $sansUnite = static fn(string $jours): string => trim(str_replace(' j', '', $jours));
        Verifier::egal([$sansUnite($ferme), $sansUnite($provisoire)], [$ligne->attr('data-ferme'), $ligne->attr('data-provisoire')], 'Ferme et provisoire de la ligne « ' . $libelle . ' ».');
        Verifier::vrai(str_contains(self::texte($ligne->filter('[data-ecart]')), $ecart), 'Écart « ' . $ecart . ' » : ' . self::texte($ligne->filter('[data-ecart]')));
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
        /** @var array{profils: list<array<string, mixed>>, total?: array<string, mixed>}|null $confrontation */
        $confrontation = $json['confrontationParProfil'] ?? null;
        Verifier::vrai(\is_array($confrontation), 'L\'API porte confrontationParProfil.');
        $jours = static fn(mixed $valeur): string => null === $valeur ? '' : \App\Projet\Presentation\Web\JoursExtension::afficher(\is_string($valeur) ? $valeur : '0');
        $total = \is_array($confrontation) ? ($confrontation['total'] ?? null) : null;
        Verifier::egal(null === $total ? 'non-saisi' : 'saisi', $ecran->attr('data-confrontation'), 'Reste à faire saisi : API et écran.');
        foreach (\is_array($confrontation) ? $confrontation['profils'] : [] as $ligne) {
            $rang = $ecran->filter('tr[data-profil="' . (\is_string($ligne['profil'] ?? null) ? $ligne['profil'] : '') . '"]');
            Verifier::egal([$jours($ligne['resteAFaire']), $jours($ligne['ferme']), $jours($ligne['provisoire']), $jours($ligne['ecartAvecProvisoire'] ?? null)], [$rang->attr('data-reste'), $rang->attr('data-ferme'), $rang->attr('data-provisoire'), $rang->attr('data-ecart-provisoire')], 'Profil ' . (\is_string($ligne['profil'] ?? null) ? $ligne['profil'] : '') . ' : API et écran.');
        }
        if (!\is_array($total)) {
            return;
        }
        $ligne = $ecran->filter('tr[data-total]');
        Verifier::egal([$jours($total['resteAFaire']), $jours($total['ferme']), $jours($total['provisoire']), $jours($total['ecartAvecProvisoire'] ?? null), \is_string($total['dateFinResultante'] ?? null) ? $total['dateFinResultante'] : ''], [$ligne->attr('data-reste'), $ligne->attr('data-ferme'), $ligne->attr('data-provisoire'), $ligne->attr('data-ecart-provisoire'), $ligne->attr('data-fin-resultante')], 'Total du projet : API et écran.');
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

    private function ligne(string $libelle): Crawler
    {
        $lignes = $this->carte()->filter('table[data-confrontation-profils] tbody tr')->reduce(static fn(Crawler $l): bool => trim($l->filter('th')->text()) === $libelle);
        Verifier::egal(1, \count($lignes), 'Ligne « ' . $libelle . ' » du tableau.');

        return $lignes;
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
