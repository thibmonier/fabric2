<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-006 (indicateurs) et de US-008 (marges, masquage des coûts individuels) : projets construits en SQL (vendu, temps, reste à faire), lus sur la fiche (écran) et par l'API.
final class IndicateursContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];
    /** @var array<string, string> identifiant du lot unique du projet par nom */
    private array $lots = [];
    /** @var array<string, mixed> */
    private array $api = [];
    private ?Crawler $fiche = null;

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly Connection $connexion,
        private readonly EntityManagerInterface $entityManager,
        private readonly JeuFictifFixtures $jeuFictif,
    ) {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('un projet :nom de :chef de :jours j vendus')]
    public function unProjetDeJoursVendus(string $nom, string $chef, string $jours): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef);
        $this->lots[$nom] = $this->base->creerLot($this->projets[$nom], $jours);
    }

    #[Given('un projet :nom de :chef valorisé à :personnes personnes, montant :montant, coût prévu :cout, achats :achats')]
    public function unProjetValorise(string $nom, string $chef, int $personnes, string $montant, string $cout, string $achats): void
    {
        [$this->projets[$nom], $this->lots[$nom]] = (new CasMarges($this->base))->avecPersonnes($personnes, $chef, $montant, $cout, $achats);
    }

    #[Given('un projet :nom de :chef valorisé à :personnes personnes sans montant de contrat')]
    public function unProjetValoriseSansMontant(string $nom, string $chef, int $personnes): void
    {
        [$this->projets[$nom], $this->lots[$nom]] = (new CasMarges($this->base))->avecPersonnes($personnes, $chef, null);
    }

    #[Given('le jeu fictif de démonstration est chargé')]
    public function leJeuFictifDeDemonstrationEstCharge(): void
    {
        (new SourcesFixtures())->load($this->entityManager);
        $this->jeuFictif->load($this->entityManager);
    }

    #[When('j\'ouvre la fiche du projet de code :code')]
    public function jOuvreLaFicheDuProjetDeCode(string $code): void
    {
        $id = $this->connexion->fetchOne('SELECT id FROM projet WHERE code = :code', ['code' => $code]);
        Verifier::vrai(\is_string($id), 'Le projet ' . $code . ' existe dans le jeu fictif.');
        $this->navigateur->appeler('GET', '/projets/' . (\is_string($id) ? $id : ''));
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    #[Then('l\'indicateur :nom affiche une valeur chiffrée')]
    public function lIndicateurAfficheUneValeurChiffree(string $nom): void
    {
        $texte = trim($this->fiche()->filter('[data-indicateur=' . $nom . ']')->text());
        Verifier::vrai(1 === preg_match('/^[−+-]?[\d ]+(,\d)? (j|%|€)$/u', Verifier::texte($texte)), 'L\'indicateur ' . $nom . ' affiche une valeur chiffrée (obtenu « ' . $texte . ' »).');
    }

    #[Given('un projet :nom de :chef sans aucun temps importé')]
    public function unProjetSansTemps(string $nom, string $chef): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef);
    }

    #[Given('le projet :nom a :jours j consommés')]
    public function leProjetAConsomme(string $nom, string $jours): void
    {
        $this->base->ajouterTemps($this->projet($nom), $this->lots[$nom] ?? null, '2026-01-05', $jours);
    }

    #[Given('le projet :nom a :jours j de reste à faire')]
    public function leProjetAUnResteAFaire(string $nom, string $jours): void
    {
        $this->base->ajouterResteAFaire($this->lots[$nom] ?? throw new \LogicException('Le projet n\'a pas de lot.'), $jours);
    }

    #[Given('le projet :nom a un budget révisé de :jours j')]
    public function leProjetAUnBudgetRevise(string $nom, string $jours): void
    {
        $this->connexion->update('projet', ['budget_jours_revise' => $jours], ['id' => $this->projet($nom)]);
    }

    #[When('j\'ouvre la fiche du projet :nom')]
    public function jOuvreLaFicheDuProjet(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom));
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    #[When('j\'appelle l\'API des indicateurs du projet :nom')]
    public function jAppelleLApiDesIndicateurs(string $nom): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->projet($nom) . '/indicateurs');
        if (200 === $this->navigateur->reponse()->getStatusCode()) {
            $this->api = $this->navigateur->reponseJson();
        }
    }

    #[Then('l\'indicateur :nom affiche :valeur')]
    public function lIndicateurAffiche(string $nom, string $valeur): void
    {
        Verifier::egal($valeur, Verifier::texte(trim($this->fiche()->filter('[data-indicateur=' . $nom . ']')->text())), 'Indicateur ' . $nom . '.');
    }

    #[Then('le détail de l\'atterrissage affiche la formule :formule')]
    public function leDetailAfficheLaFormule(string $formule): void
    {
        Verifier::egal($formule, $this->fiche()->filter('details[data-detail=atterrissage] [data-formule]')->text(), 'Formule affichée.');
    }

    #[Then('le détail de l\'atterrissage est identique à celui de l\'API')]
    public function leDetailEstIdentiqueALApi(): void
    {
        $atterrissage = $this->atterrissageApi();
        $detail = $this->fiche()->filter('details[data-detail=atterrissage]');
        Verifier::egal($atterrissage['formule'] ?? null, $detail->filter('[data-formule]')->text(), 'Formule.');
        foreach ((array) ($atterrissage['termes'] ?? []) as $terme => $valeur) {
            Verifier::egal(
                \is_string($valeur) ? number_format((float) $valeur, 2, ',', ' ') . ' j' : 'non saisi',
                $detail->filter('[data-terme=' . $terme . ']')->text(),
                'Terme ' . $terme . '.',
            );
        }
    }

    #[Then('l\'atterrissage de l\'API n\'est pas calculé')]
    public function lAtterrissageDeLApiNEstPasCalcule(): void
    {
        Verifier::egal(null, $this->atterrissageApi()['jours'] ?? null, 'Atterrissage de l\'API.');
    }

    #[Then('le détail :nom affiche la formule :formule')]
    public function leDetailAfficheLaFormuleDe(string $nom, string $formule): void
    {
        Verifier::egal($formule, $this->fiche()->filter('details[data-detail=' . $nom . '] [data-formule]')->text(), 'Formule de ' . $nom . '.');
    }

    #[Then('le détail :nom affiche le terme :terme à :valeur')]
    public function leDetailAfficheLeTerme(string $nom, string $terme, string $valeur): void
    {
        Verifier::egal($valeur, trim($this->fiche()->filter('details[data-detail=' . $nom . '] [data-terme=' . $terme . ']')->text()), 'Terme ' . $terme . '.');
    }

    #[Then('l\'écart de marge est :statut et dit :libelle')]
    public function lEcartDeMargeEst(string $statut, string $libelle): void
    {
        $ecart = $this->fiche()->filter('[data-indicateur=ecart-marge]');
        Verifier::egal($statut, $ecart->attr('data-statut'), 'Statut de l\'écart de marge.');
        Verifier::vrai(str_contains($ecart->text(), $libelle), 'L\'écart de marge dit « ' . $libelle . ' », pas seulement une couleur.');
    }

    #[Then('la page ne contient aucun coût par personne')]
    public function laPageNeContientAucunCoutParPersonne(): void
    {
        $page = (string) $this->navigateur->reponse()->getContent();
        foreach (['COL-', '400,00', 'cout_journalier'] as $interdit) {
            Verifier::vrai(!str_contains($page, $interdit), 'La page ne contient pas « ' . $interdit . ' ».');
        }
    }

    #[Then('la page ne contient pas :texte')]
    public function laPageNeContientPas(string $texte): void
    {
        Verifier::vrai(!str_contains((string) $this->navigateur->reponse()->getContent(), $texte), 'La page ne contient pas « ' . $texte . ' ».');
    }

    #[Then('la réponse de l\'API ne contient pas :texte')]
    public function laReponseDeLApiNeContientPas(string $texte): void
    {
        Verifier::vrai(!str_contains((string) $this->navigateur->reponse()->getContent(), $texte), 'L\'API ne contient pas « ' . $texte . ' ».');
    }

    #[Then('l\'API signale l\'écart de marge :statut avec le libellé :libelle')]
    public function lApiSignaleLEcart(string $statut, string $libelle): void
    {
        $ecart = $this->marges()['ecart'] ?? null;
        Verifier::vrai(\is_array($ecart), 'L\'API renvoie l\'écart de marge.');
        Verifier::egal($statut, \is_array($ecart) ? $ecart['statut'] ?? null : null, 'Statut de l\'écart (API).');
        Verifier::egal($libelle, \is_array($ecart) ? $ecart['libelle'] ?? null : null, 'Libellé de l\'écart (API).');
    }

    #[Then('l\'API donne la marge :a à :valeurA et la marge :b à :valeurB')]
    public function lApiDonneLesMarges(string $a, string $valeurA, string $b, string $valeurB): void
    {
        foreach ([$a => $valeurA, $b => $valeurB] as $nom => $valeur) {
            Verifier::egal($valeur, $this->marge($nom)['pourcentage'] ?? null, 'Marge ' . $nom . ' (API).');
        }
    }

    #[Then('l\'API masque la marge :nom avec la raison :raison')]
    public function lApiMasqueLaMarge(string $nom, string $raison): void
    {
        $marge = $this->marge($nom);
        Verifier::egal('masque', $marge['statut'] ?? null, 'Statut de la marge ' . $nom . '.');
        Verifier::egal($raison, $marge['raison'] ?? null, 'Raison du masquage.');
        Verifier::vrai(\array_key_exists('pourcentage', $marge) && null === $marge['pourcentage'], 'Marge masquée : aucune valeur.');
    }

    #[Then('l\'API donne la marge :nom non calculable')]
    public function lApiDonneLaMargeNonCalculable(string $nom): void
    {
        Verifier::egal('non_calculable', $this->marge($nom)['statut'] ?? null, 'Statut de la marge ' . $nom . '.');
    }

    /** @return array<string, mixed> */
    private function marge(string $nom): array
    {
        $marge = $this->marges()[$nom] ?? null;
        Verifier::vrai(\is_array($marge), 'L\'API renvoie la marge ' . $nom . '.');

        /** @var array<string, mixed> $marge */
        return $marge;
    }

    /** @return array<string, mixed> */
    private function marges(): array
    {
        $marges = $this->api['marges'] ?? null;
        Verifier::vrai(\is_array($marges), 'L\'API renvoie les marges.');

        /** @var array<string, mixed> $marges */
        return $marges;
    }

    /** @return array<string, mixed> */
    private function atterrissageApi(): array
    {
        $atterrissage = $this->api['atterrissage'] ?? null;
        Verifier::vrai(\is_array($atterrissage), 'L\'API renvoie l\'atterrissage.');

        /** @var array<string, mixed> $atterrissage */
        return $atterrissage;
    }

    private function projet(string $nom): string
    {
        return $this->projets[$nom] ?? throw new \LogicException(\sprintf('Projet « %s » inconnu du scénario.', $nom));
    }

    private function fiche(): Crawler
    {
        return $this->fiche ?? throw new \LogicException('Aucune fiche ouverte.');
    }
}
