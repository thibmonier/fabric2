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

// Étapes de US-048 : écran Finance et API. Toutes les phrases commencent par « sur la finance » : elles ne se confondent pas avec celles des autres écrans.
final class FinanceContext implements Context
{
    private readonly BaseProjets $base;
    private ?int $statut = null;
    private ?string $projet = null;
    /** @var array<string, mixed> */
    private array $api = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur la finance, un projet de :montant € a produit :jours jours le mois dernier et facturé :facture €')]
    public function unProjet(string $montant, string $jours, string $facture): void
    {
        $this->base->definirCoutProfil('dev', '300');
        $projet = $this->projet = $this->base->creerProjet(montantContrat: $montant, coutPrevu: '60000', achats: '1000');
        $lot = $this->base->creerLot($projet, '200');
        $lundi = (HorlogeFigee::relatif('first day of last month'))->modify('first monday of this month')->format('Y-m-d');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, $lot, $lundi, $jours);
        $this->base->ajouterEcheance($projet, 'Jalon 1', $lundi, $facture, 'facturee', $lundi);
        $this->connexion->insert('fait_quotidien_projet', ['projet_id' => $projet, 'jour' => $lundi, 'consomme_jours' => $jours, 'raf_jours' => '180', 'statut_calcule' => 'complet']);
    }

    #[Given('sur la finance, une échéance de :montant € non facturée est prévue dans :jours jours')]
    public function uneEcheanceAVenir(string $montant, string $jours): void
    {
        $this->base->ajouterEcheance($this->projet ?? throw new \LogicException('Un projet d\'abord.'), 'Solde', HorlogeFigee::jour('+' . $jours . ' days'), $montant, 'prevue');
    }

    #[Given('sur la finance, une échéance de :montant € non facturée était prévue il y a :jours jours')]
    public function uneEcheanceEnRetard(string $montant, string $jours): void
    {
        $this->base->ajouterEcheance($this->projet ?? throw new \LogicException('Un projet d\'abord.'), 'Recette', HorlogeFigee::jour('-' . $jours . ' days'), $montant);
    }

    #[When('sur la finance, j\'ouvre l\'écran')]
    public function jOuvreLEcran(): void
    {
        $this->ouvrir('/finance');
    }

    #[When('sur la finance, j\'ouvre l\'écran avec :requete')]
    public function jOuvreLEcranAvec(string $requete): void
    {
        $this->ouvrir('/finance' . $requete);
    }

    #[When('sur la finance, j\'appelle l\'API')]
    public function jAppelleLApi(): void
    {
        $this->ouvrir('/api/v1/bu/finance');
        $this->api = 200 === $this->statut ? $this->navigateur->reponseJson() : [];
    }

    #[Then('sur la finance, la page répond :statut')]
    public function laPageRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statut, 'Statut de la réponse.');
    }

    #[Then('sur la finance, le menu propose :libelle')]
    public function leMenuPropose(string $libelle): void
    {
        Verifier::vrai(str_contains($this->texte('.coque__nav'), $libelle), 'Le menu propose « ' . $libelle . ' ».');
    }

    #[Then('sur la finance, les tuiles sont :codes')]
    public function lesTuilesSont(string $codes): void
    {
        $tuiles = $this->page()->filter('[data-finance-tuile]')->each(static fn(Crawler $n): string => (string) $n->attr('data-finance-tuile'));
        Verifier::egal(explode(', ', $codes), $tuiles, 'Tuiles, dans l\'ordre de la maquette.');
    }

    #[Then('sur la finance, la tuile :code dit :texte')]
    public function laTuileDit(string $code, string $texte): void
    {
        $contenu = $this->texte('[data-finance-tuile=' . $code . ']');
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('La tuile %s dit « %s » (obtenu « %s »).', $code, $texte, $contenu));
    }

    #[Then('sur la finance, le graphique :nom compte :nombre mois')]
    public function leGraphiqueCompte(string $nom, int $nombre): void
    {
        Verifier::egal($nombre, $this->page()->filter('[data-finance-graphique=' . $nom . '] tbody tr')->count(), 'Mois du tableau de données du graphique ' . $nom . '.');
    }

    #[Then('sur la finance, le graphique :nom compte au plus :nombre mois')]
    public function leGraphiqueCompteAuPlus(string $nom, int $nombre): void
    {
        $mois = $this->page()->filter('[data-finance-graphique=' . $nom . '] tbody tr')->count();
        Verifier::vrai($mois >= 1 && $mois <= $nombre, 'Le graphique ' . $nom . ' compte ' . $mois . ' mois.');
    }

    #[Then('sur la finance, le graphique :nom est en colonnes sur la carte, alternative repliée')]
    public function leGraphiqueEstEnColonnes(string $nom): void
    {
        $graphique = $this->page()->filter('[data-finance-graphique=' . $nom . '] [data-controller=graphique]');
        Verifier::egal(1, $graphique->count(), 'Graphique ' . $nom . '.');
        $options = json_decode((string) $graphique->attr('data-graphique-options-value'), true);
        \assert(\is_array($options));
        Verifier::egal('colonnes', $options['type'] ?? null, 'Type du graphique ' . $nom . '.');
        Verifier::egal(true, $options['transparent'] ?? null, 'Fond transparent du graphique ' . $nom . '.');
        Verifier::egal(0, $this->page()->filter('[data-finance-graphique=' . $nom . '].panneau--graphique')->count(), 'Pas de surface blanche imposée à la carte ' . $nom . '.');
    }

    #[Then('sur la finance, le graphique :nom repère les mois sous la cible')]
    public function leGraphiqueRepere(string $nom): void
    {
        $graphique = $this->page()->filter('[data-finance-graphique=' . $nom . '] [data-controller=graphique]');
        $options = json_decode((string) $graphique->attr('data-graphique-options-value'), true);
        \assert(\is_array($options));
        $annotations = $options['annotations'] ?? [];
        \assert(\is_array($annotations));
        Verifier::vrai(\is_array($options['bande'] ?? null) && \in_array('▲', $annotations, true), 'Bande de cible et ▲ sur les mois sous la cible.');
    }

    #[Then('sur la finance, le bouton de réinitialisation est :etat')]
    public function leBoutonDeReinitialisation(string $etat): void
    {
        Verifier::egal('visible' === $etat ? 1 : 0, $this->page()->filter('[data-finance-filtres] [data-reinitialiser]')->count(), 'Lien « Réinitialiser ».');
    }

    #[Then('sur la finance, le statut du premier projet commence par :pastille')]
    public function leStatutCommencePar(string $pastille): void
    {
        $statut = $this->texte('[data-finance-projet] [data-finance-statut]');
        Verifier::vrai(str_starts_with($statut, $pastille), 'Statut « ' . $statut . ' » commence par ' . $pastille . '.');
    }

    #[Then('sur la finance, le tableau compte :nombre projet(s) renvoyant vers sa fiche')]
    public function leTableauCompte(int $nombre): void
    {
        Verifier::egal($nombre, $this->page()->filter('[data-finance-projet] a[href^="/projets/"]')->count(), 'Lignes du tableau avec lien vers la fiche.');
    }

    #[Then('sur la finance, le total de la marge perdue dit :texte')]
    public function leTotalDit(string $texte): void
    {
        Verifier::vrai(str_contains($this->texte('[data-finance-total]'), $texte), 'Le total dit « ' . $texte . ' ».');
    }

    #[Then('sur la finance, la période choisie est :periode')]
    public function laPeriodeChoisie(string $periode): void
    {
        Verifier::egal($periode, $this->page()->filter('select[name=periode] option[selected]')->attr('value'), 'Période choisie.');
    }

    #[Then('sur la finance, le bloc :nom dit :texte')]
    public function leBlocDit(string $nom, string $texte): void
    {
        $contenu = $this->texte('[data-finance-' . $nom . ']');
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('Le bloc %s dit « %s » (obtenu « %s »).', $nom, $texte, $contenu));
    }

    #[Then('sur la finance, l\'API donne :nombre échéances à émettre pour :total €')]
    public function lApiDonneLesEcheances(int $nombre, string $total): void
    {
        $bloc = $this->api['aEmettre'] ?? [];
        \assert(\is_array($bloc));
        Verifier::egal([$nombre, $total . '.00'], [$bloc['nombre'] ?? null, $bloc['total'] ?? null], 'Factures à émettre de l\'API.');
    }

    #[Then('sur la finance, aucune marge n\'est affichée')]
    public function aucuneMarge(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-finance-marge], [data-finance-total]')->count(), 'Aucune marge ni total de marge.');
        Verifier::vrai(!str_contains($this->texte('body'), '39,0'), 'Aucun pourcentage de marge déductible.');
    }

    #[Then('sur la finance, le CA produit est masqué')]
    public function leCaProduitEstMasque(): void
    {
        Verifier::vrai(str_contains($this->texte('[data-finance-tuile=ca_produit]'), 'Masqué'), 'La tuile du CA produit est masquée.');
        Verifier::egal(0, $this->page()->filter('[data-finance-graphique=ca] [data-controller=graphique], [data-finance-projets] [data-label="Produit"]')->count(), 'Ni graphique du CA ni colonne Produit.');
        Verifier::vrai(!str_contains($this->texte('body'), '10,0 k€'), 'Aucun CA produit déductible.');
    }

    #[Then('sur la finance, le tableau dit :texte de produit pour le premier projet')]
    public function leTableauDitLeProduit(string $texte): void
    {
        $cellule = $this->texte('[data-finance-projets] tbody tr:first-child [data-label=Produit]');
        Verifier::vrai(str_contains($cellule, $texte), \sprintf('Le produit du projet dit « %s » (obtenu « %s »).', $texte, $cellule));
    }

    #[Then('sur la finance, l\'API ne donne aucun CA produit')]
    public function lApiNeDonneAucunCaProduit(): void
    {
        $projets = $this->api['projets'] ?? [];
        \assert(\is_array($projets));
        $premier = $projets[0] ?? [];
        \assert(\is_array($premier));
        $cles = ['caProduit' => $this->api, 'resteAFacturer' => $this->api, 'produit' => $premier, 'avance' => $premier];
        foreach ($cles as $cle => $source) {
            Verifier::vrai(null === ($source[$cle] ?? null), 'L\'API ne donne pas « ' . $cle . ' » (clé absente ou nulle).');
        }
    }

    #[Then('sur la finance, l\'API donne :nombre projet dont la marge à terminaison est :marge')]
    public function lApiDonne(int $nombre, string $marge): void
    {
        $projets = $this->api['projets'] ?? [];
        \assert(\is_array($projets));
        Verifier::egal($nombre, \count($projets), 'Projets de l\'API.');
        $premier = $projets[0] ?? [];
        \assert(\is_array($premier));
        Verifier::egal($marge, $premier['margeATerminaison'] ?? null, 'Marge à terminaison de l\'API.');
    }

    #[Then('sur la finance, la liste des projets sous leur marge vendue compte :nombre projet(s) renvoyant vers sa fiche')]
    public function laListeSousMargeCompte(int $nombre): void
    {
        Verifier::egal($nombre, $this->page()->filter('[data-sous-marge-projet] a[href^="/projets/"]')->count(), 'Lignes de la liste sous marge avec lien vers la fiche.');
    }

    #[Then('sur la finance, la liste des projets sous leur marge vendue dit :texte')]
    public function laListeSousMargeDit(string $texte): void
    {
        $contenu = $this->texte('[data-sous-marge]');
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('La liste dit « %s » (obtenu « %s »).', $texte, $contenu));
    }

    #[Then('sur la finance, la tuile de la liste sous marge :code dit :texte')]
    public function laTuileSousMargeDit(string $code, string $texte): void
    {
        $contenu = $this->texte('[data-sous-marge-tuile=' . $code . ']');
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('La tuile %s dit « %s » (obtenu « %s »).', $code, $texte, $contenu));
    }

    #[Then('sur la finance, aucun montant de la liste sous marge n\'est affiché')]
    public function aucunMontantSousMarge(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-sous-marge-projet], [data-sous-marge-perdu]')->count(), 'Aucune ligne ni montant perdu.');
        Verifier::vrai(!str_contains($this->texte('[data-sous-marge]'), '€'), 'Aucun euro dans la liste masquée.');
    }

    #[Then('sur la finance, l\'API donne :nombre projet sous leur marge vendue')]
    public function lApiDonneSousMarge(int $nombre): void
    {
        $liste = $this->api['projetsSousMarge'] ?? null;
        \assert(\is_array($liste));
        Verifier::egal($nombre, \count($liste), 'Projets sous leur marge vendue de l\'API.');
    }

    #[Then('sur la finance, l\'API ne donne aucune liste de projets sous leur marge vendue')]
    public function lApiNeDonneAucuneListeSousMarge(): void
    {
        Verifier::vrai(null === ($this->api['projetsSousMarge'] ?? null), 'La liste sous marge est nulle quand les coûts sont masqués.');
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
