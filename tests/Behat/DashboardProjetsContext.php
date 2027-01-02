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

// Étapes de US-057 : dashboard Projets et API. Toutes les phrases commencent par « sur le dashboard projets » : elles ne se confondent pas avec celles des autres écrans.
final class DashboardProjetsContext implements Context
{
    private readonly BaseProjets $base;
    private ?int $statut = null;
    /** @var array<string, mixed> */
    private array $api = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur le dashboard projets, le projet :nom de :vendu jours vendus a consommé :consomme jours avec :reste jours restants et une santé :sante')]
    public function unProjet(string $nom, string $vendu, string $consomme, string $reste, string $sante): void
    {
        if (false === $this->connexion->fetchOne("SELECT 1 FROM cout_profil WHERE profil_code = 'dev'")) {
            $this->base->definirCoutProfil('dev', '300');
        }
        $projet = $this->base->creerProjet(montantContrat: '100000', coutPrevu: '60000');
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $projet]);
        $lot = $this->base->creerLot($projet, $vendu);
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, $lot, HorlogeFigee::jour('-14 days'), $consomme);
        $this->connexion->insert('fait_quotidien_projet', ['projet_id' => $projet, 'jour' => HorlogeFigee::jour('-7 days'), 'consomme_jours' => $consomme, 'raf_jours' => $reste, 'statut_calcule' => 'complet', 'sante_calculee' => $sante]);
    }

    #[When('sur le dashboard projets, j\'ouvre l\'écran')]
    public function jOuvreLEcran(): void
    {
        $this->ouvrir('/dashboard/projets');
    }

    #[When('sur le dashboard projets, j\'ouvre l\'écran avec :requete')]
    public function jOuvreLEcranAvec(string $requete): void
    {
        $this->ouvrir('/dashboard/projets' . $requete);
    }

    #[When('sur le dashboard projets, j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->ouvrir('/accueil');
    }

    #[When('sur le dashboard projets, j\'appelle l\'API')]
    public function jAppelleLApi(): void
    {
        $this->ouvrir('/api/v1/bu/projets');
        $this->api = 200 === $this->statut ? $this->navigateur->reponseJson() : [];
    }

    #[Then('sur le dashboard projets, la page répond :statut')]
    public function laPageRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statut, 'Statut de la réponse.');
    }

    #[Then('sur le dashboard projets, la section « Dashboards » du menu propose :libelles')]
    public function laSectionPropose(string $libelles): void
    {
        Verifier::egal(explode(', ', $libelles), $this->textes('.coque__nav [data-menu-section=dashboards] > li > a'), 'Entrées de la section « Dashboards ».');
    }

    #[Then('sur le dashboard projets, la liste « Projets » du menu ne propose pas :libelle')]
    public function laListeNePropose(string $libelle): void
    {
        Verifier::vrai(!\in_array($libelle, $this->textes('.coque__nav [data-menu-section=principale] > li > a'), true), 'La liste « Projets » ne propose pas « ' . $libelle . ' ».');
    }

    #[Then('sur le dashboard projets, le menu n\'a aucune section « Dashboards »')]
    public function leMenuNALaucuneSection(): void
    {
        Verifier::egal(0, $this->page()->filter('.coque__nav [data-menu-section=dashboards]')->count(), 'Section « Dashboards ».');
    }

    #[Then('sur le dashboard projets, les tuiles sont :codes')]
    public function lesTuilesSont(string $codes): void
    {
        Verifier::egal(explode(', ', $codes), $this->page()->filter('[data-dashboard-tuile]')->each(static fn(Crawler $n): string => (string) $n->attr('data-dashboard-tuile')), 'Tuiles, dans l\'ordre de la maquette.');
    }

    #[Then('sur le dashboard projets, la tuile :code dit :texte')]
    public function laTuileDit(string $code, string $texte): void
    {
        $contenu = $this->texte('[data-dashboard-tuile=' . $code . ']');
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('La tuile %s dit « %s » (obtenu « %s »).', $code, $texte, $contenu));
    }

    #[Then('sur le dashboard projets, le graphique :nom classe :projets avec un seuil de :seuil %')]
    public function leGraphiqueClasse(string $nom, string $projets, int $seuil): void
    {
        $options = $this->options($nom);
        Verifier::egal(explode(', ', $projets), $options['categories'] ?? null, 'Projets classés par dérive décroissante.');
        $seuils = $options['seuils'] ?? [];
        \assert(\is_array($seuils));
        Verifier::egal($seuil, $seuils['rouge'] ?? null, 'Seuil rouge du graphique.');
    }

    #[Then('sur le dashboard projets, la barre :rang du graphique :nom dit :texte')]
    public function laBarreDit(int $rang, string $nom, string $texte): void
    {
        $details = $this->options($nom)['details'] ?? [];
        \assert(\is_array($details));
        Verifier::egal($texte, $details[$rang - 1] ?? null, 'Libellé de la barre ' . $rang . '.');
    }

    #[Then('sur le dashboard projets, le nuage compte :nombre points')]
    public function leNuageCompte(int $nombre): void
    {
        $points = $this->options('nuage')['points'] ?? [];
        \assert(\is_array($points));
        Verifier::egal($nombre, \count($points), 'Points du nuage.');
    }

    #[Then('sur le dashboard projets, le tableau de données du nuage compte :nombre lignes')]
    public function leTableauDuNuageCompte(int $nombre): void
    {
        Verifier::egal($nombre, $this->page()->filter('[data-dashboard-graphique=nuage] [data-graphique-points] tbody tr')->count(), 'Lignes du tableau de données du nuage (rendu serveur, sans JavaScript).');
        Verifier::egal(2, $this->page()->filter('[data-dashboard-graphique=nuage] [data-graphique-formes] li')->count(), 'Légende des formes du nuage (losange critique, rond autre).');
    }

    #[Then('sur le dashboard projets, le tableau liste dans l\'ordre :projets')]
    public function leTableauListe(string $projets): void
    {
        Verifier::egal(explode(', ', $projets), $this->page()->filter('[data-dashboard-projet] [data-nom]')->each(static fn(Crawler $n): string => trim($n->text())), 'Ordre des projets du tableau.');
    }

    #[Then('sur le dashboard projets, chaque ligne du tableau renvoie vers la fiche de son projet')]
    public function chaqueLigneRenvoie(): void
    {
        $lignes = $this->page()->filter('[data-dashboard-projet]');
        Verifier::vrai($lignes->count() > 0, 'Des lignes dans le tableau.');
        Verifier::egal($lignes->count(), $this->page()->filter('[data-dashboard-projet] a[href^="/projets/"]')->count(), 'Un lien vers la fiche par ligne.');
    }

    #[Then('sur le dashboard projets, la ligne :nom dit :texte')]
    public function laLigneDit(string $nom, string $texte): void
    {
        $ligne = $this->page()->filter('[data-dashboard-projet]')->reduce(static fn(Crawler $n): bool => str_contains($n->text(), $nom));
        Verifier::vrai($ligne->count() > 0, 'La ligne de « ' . $nom . ' ».');
        $contenu = trim((string) preg_replace('/\s+/u', ' ', $ligne->first()->text()));
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('La ligne de %s dit « %s » (obtenu « %s »).', $nom, $texte, $contenu));
    }

    #[Then('sur le dashboard projets, aucune marge n\'est affichée')]
    public function aucuneMarge(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-dashboard-marge], [data-dashboard-graphique=nuage] [data-controller=graphique]')->count(), 'Aucune marge ni nuage.');
        Verifier::egal(0, $this->page()->filter('[data-dashboard-projets-tableau] [data-label="Marge finale"]')->count(), 'Aucune colonne « Marge finale ».');
        Verifier::vrai(!str_contains($this->texte('body'), 'Marge finale'), 'Aucune « Marge finale » à l\'écran.');
        Verifier::vrai(1 === preg_match('/Masquée/u', $this->texte('[data-dashboard-tuile=marge]')), 'La tuile de marge dit « Masquée ».');
    }

    #[Then('sur le dashboard projets, le nuage est absent')]
    public function leNuageEstAbsent(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-dashboard-graphique=nuage] [data-controller=graphique]')->count(), 'Aucun nuage de points.');
    }

    #[Then('sur le dashboard projets, la dérive reste affichée')]
    public function laDeriveResteAffichee(): void
    {
        Verifier::vrai(str_contains($this->texte('[data-dashboard-projets-tableau]'), '+12,5 %'), 'La dérive n\'est pas un coût.');
    }

    #[Then('sur le dashboard projets, chaque bloc dit :texte')]
    public function chaqueBlocDit(string $texte): void
    {
        foreach (['sante', 'atterrissage', 'marge'] as $tuile) {
            Verifier::vrai(str_contains($this->texte('[data-dashboard-tuile=' . $tuile . ']'), $texte), 'La tuile ' . $tuile . ' dit « ' . $texte . ' ».');
        }
        Verifier::vrai(str_contains($this->texte('[data-dashboard-vide]'), $texte), 'Le corps de l\'écran dit « ' . $texte . ' ».');
    }

    #[Then('sur le dashboard projets, aucun chiffre n\'est inventé')]
    public function aucunChiffreInvente(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-dashboard-projet], [data-dashboard-graphique] [data-controller=graphique]')->count(), 'Ni ligne, ni graphique.');
        Verifier::vrai(!str_contains($this->texte('[data-dashboard-tuile=atterrissage]'), ' 0 j'), 'Aucun « 0 j » à la place d\'une absence.');
    }

    #[Then('sur le dashboard projets, l\'API ne donne aucune marge')]
    public function lApiNeDonneAucuneMarge(): void
    {
        $projets = $this->api['projets'] ?? [];
        \assert(\is_array($projets));
        $premier = $projets[0] ?? [];
        \assert(\is_array($premier));
        Verifier::vrai(null === ($this->api['margeATerminaison'] ?? null) && null === ($this->api['margeVendue'] ?? null) && [] === ($this->api['nuage'] ?? null) && null === ($premier['margeFinale'] ?? null) && null === ($premier['margeVendue'] ?? null), 'Aucune marge dans l\'API.');
    }

    #[Then('sur le dashboard projets, l\'API donne :nombre projet de dérive :derive et de santé :sante')]
    public function lApiDonne(int $nombre, string $derive, string $sante): void
    {
        $projets = $this->api['projets'] ?? [];
        \assert(\is_array($projets));
        Verifier::egal($nombre, \count($projets), 'Projets de l\'API.');
        $premier = $projets[0] ?? [];
        \assert(\is_array($premier));
        Verifier::egal([$derive, $sante], [$premier['derive'] ?? null, $premier['sante'] ?? null], 'Dérive et santé de l\'API.');
    }

    /** @return array<string, mixed> */
    private function options(string $graphique): array
    {
        $noeud = $this->page()->filter('[data-dashboard-graphique=' . $graphique . '] [data-controller=graphique]');
        Verifier::vrai($noeud->count() > 0, 'Le graphique « ' . $graphique . ' » est présent.');
        $options = json_decode((string) $noeud->first()->attr('data-graphique-options-value'), true);
        \assert(\is_array($options));

        /** @var array<string, mixed> $options */
        return $options;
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
