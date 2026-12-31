<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-032 : la fiche projet (en-tête, cartes KPI, calcul de la marge) lue dans le HTML de la dernière réponse.
final class FicheProjetContext implements Context
{
    public function __construct(private readonly Navigateur $navigateur) {}

    #[Then('l\'en-tête de la fiche donne le client, le type et le chef de projet')]
    public function lEnTeteDonneLaMeta(): void
    {
        $meta = trim($this->page()->filter('.titre-page__sous-titre')->text());
        Verifier::vrai(\count(explode(' · ', $meta)) >= 3, 'La méta « client · type · chef de projet » est affichée (obtenu « ' . $meta . ' »).');
    }

    #[Then('la fiche montre les cartes :a, :b, :c et :d')]
    public function laFicheMontreLesCartes(string $a, string $b, string $c, string $d): void
    {
        $libelles = $this->page()->filter('.kpi .kpi__libelle')->each(static fn(Crawler $n): string => trim($n->text()));
        Verifier::egal([$a, $b, $c, $d], $libelles, 'Cartes KPI de la fiche.');
    }

    #[Then('la carte de la fiche :libelle affiche :valeur')]
    public function laCarteAffiche(string $libelle, string $valeur): void
    {
        Verifier::egal($valeur, Verifier::texte(trim($this->carte($libelle)->filter('.kpi__valeur, .kpi__absence')->first()->text())), 'Valeur de la carte ' . $libelle . '.');
    }

    #[Then('la note de la carte :libelle contient :texte')]
    public function laNoteContient(string $libelle, string $texte): void
    {
        $note = Verifier::texte((string) preg_replace('/\s+/u', ' ', $this->carte($libelle)->filter('.kpi__note')->first()->text()));
        Verifier::vrai(str_contains($note, $texte), 'La note de ' . $libelle . ' contient « ' . $texte . ' » (obtenu « ' . $note . ' »).');
    }

    #[Then('le point hebdomadaire est une action qui ouvre le point du projet')]
    public function lePointHebdomadaireEstActif(): void
    {
        $action = $this->page()->filter('a[data-action-point-hebdomadaire]');
        Verifier::vrai(1 === \count($action) && str_ends_with((string) $action->attr('href'), '/point-hebdomadaire'), 'L\'action ouvre l\'écran du point hebdomadaire.');
    }

    #[Then('la ligne :ligne du calcul de la marge affiche :valeur')]
    public function laLigneDuCalculAffiche(string $ligne, string $valeur): void
    {
        $montant = $this->page()->filter('[data-calcul-marge] [data-ligne=' . $ligne . '] [data-montant]');
        Verifier::egal($valeur, Verifier::texte(trim($montant->text())), 'Ligne ' . $ligne . ' du calcul de la marge.');
    }

    #[Then('le motif du masquage est affiché')]
    public function leMotifEstAffiche(): void
    {
        Verifier::vrai(str_contains($this->page()->filter('[data-calcul-marge]')->text(), 'Masqué : moins de 3 personnes'), 'Le motif du masquage est affiché.');
    }

    #[Then('le HTML de la fiche ne contient aucun euro')]
    public function lHtmlNeContientAucunEuro(): void
    {
        Verifier::vrai(!str_contains((string) $this->navigateur->client()->getResponse()->getContent(), '€'), 'Aucun euro dans le HTML de la fiche masquée.');
    }

    // US-040 : ordre des cinq blocs de la fiche (maquette fiche-projet), lu dans l'ordre du document.
    #[Then('sur la fiche projet, les blocs sont dans l\'ordre : indicateurs, atterrissage, staffing, échéancier, calcul de la marge, notes')]
    public function lOrdreDesBlocs(): void
    {
        $attendu = ['data-indicateurs', 'titre-graphique-atterrissage', 'titre-graphique-staffing', 'titre-echeancier', 'titre-calcul-marge', 'titre-notes'];
        $html = $this->navigateur->client()->getResponse()->getContent();
        $positions = array_map(static fn(string $repere): int|false => strpos((string) $html, $repere), $attendu);
        Verifier::vrai(!\in_array(false, $positions, true), 'Les six blocs de la fiche sont présents.');
        $tri = $positions;
        sort($tri);
        Verifier::egal($tri, $positions, 'Les blocs suivent l\'ordre de la maquette.');
    }

    #[Then('sur la fiche projet, ni la saisie du reste à faire, ni son historique, ni le formulaire de note, ni celui d\'arbitrage ne sont affichés')]
    public function lesDetailsSontSortis(): void
    {
        foreach (['#titre-raf', '#titre-historique', '[data-fil-notes-formulaire]', '[data-demande-arbitrage]'] as $selecteur) {
            Verifier::egal(0, $this->page()->filter($selecteur)->count(), 'Absent de la fiche : ' . $selecteur);
        }
    }

    #[When('sur la fiche projet, je suis le lien du sous-écran :ecran')]
    public function jeSuisLeLien(string $ecran): void
    {
        $lien = $this->page()->filter('a[data-sous-ecran="' . $ecran . '"]');
        Verifier::egal(1, $lien->count(), 'Un lien vers le sous-écran ' . $ecran . '.');
        $this->navigateur->appeler('GET', (string) $lien->attr('href'));
    }

    #[Then('sur la fiche projet, le sous-écran s\'intitule :titre')]
    public function leSousEcranSIntitule(string $titre): void
    {
        Verifier::vrai(str_contains($this->page()->filter('h1')->text(), $titre), 'Le titre du sous-écran contient « ' . $titre . ' ».');
    }

    #[Then('sur la fiche projet, le sous-écran renvoie à la fiche')]
    public function leSousEcranRenvoie(): void
    {
        $retour = $this->page()->filter('a[data-retour-fiche]');
        Verifier::egal(1, $retour->count(), 'Un lien de retour à la fiche.');
        // Le staffing suit la maquette : le lien de retour est le projet du fil d'Ariane.
        $filDArianne = $this->page()->filter('nav[aria-label="Fil d’Ariane"] a[data-retour-fiche]')->count() > 0;
        Verifier::vrai($filDArianne || str_contains($retour->text(), 'Retour à la fiche'), 'Le lien dit « Retour à la fiche » ou ouvre la fiche depuis le fil d’Ariane.');
    }

    private function carte(string $libelle): Crawler
    {
        $cartes = $this->page()->filter('.kpi')->reduce(static fn(Crawler $n): bool => $libelle === trim($n->filter('.kpi__libelle')->text()));
        Verifier::vrai(1 === \count($cartes), 'La carte « ' . $libelle . ' » existe.');

        return $cartes;
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
