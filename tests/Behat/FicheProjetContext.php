<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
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
        Verifier::egal($valeur, trim($this->carte($libelle)->filter('.kpi__valeur, .kpi__absence')->first()->text()), 'Valeur de la carte ' . $libelle . '.');
    }

    #[Then('la note de la carte :libelle contient :texte')]
    public function laNoteContient(string $libelle, string $texte): void
    {
        $note = (string) preg_replace('/\s+/u', ' ', $this->carte($libelle)->filter('.kpi__note')->first()->text());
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
        Verifier::egal($valeur, trim($montant->text()), 'Ligne ' . $ligne . ' du calcul de la marge.');
    }

    #[Then('le motif du masquage est affiché')]
    public function leMotifEstAffiche(): void
    {
        Verifier::vrai(str_contains($this->page()->filter('[data-calcul-marge]')->text(), 'Masqué : moins de 3 personnes'), 'Le motif du masquage est affiché.');
    }

    #[Then('le HTML de la fiche ne contient aucun euro')]
    public function lHtmlNeContientAucunEuro(): void
    {
        Verifier::vrai(!str_contains((string) $this->navigateur->reponse()->getContent(), '€'), 'Aucun euro dans le HTML de la fiche masquée.');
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
