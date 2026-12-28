<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-031 : la liste des projets de la maquette (indicateurs, tri par dérive, recherche, marge masquée), projets construits en SQL puis lus à l'écran et par l'API.
final class ListeProjetsContext implements Context
{
    private readonly BaseProjets $base;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('le projet :nom de :chef vendu :vendu j, :consomme j consommés, :reste j de reste à faire')]
    public function leProjetAvecResteAFaire(string $nom, string $chef, string $vendu, string $consomme, string $reste): void
    {
        $this->creer($nom, $chef, $vendu, $consomme, $reste);
    }

    #[Given('le projet :nom de :chef vendu :vendu j, :consomme j consommés, sans reste à faire')]
    public function leProjetSansResteAFaire(string $nom, string $chef, string $vendu, string $consomme): void
    {
        $this->creer($nom, $chef, $vendu, $consomme, null);
    }

    #[Given('le projet :nom de :chef valorisé à :personnes personnes')]
    public function leProjetValorise(string $nom, string $chef, int $personnes): void
    {
        [$projet] = (new CasMarges($this->base))->avecPersonnes($personnes, $chef);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $projet]);
    }

    #[When('j\'ouvre la liste des projets triée par dérive croissante')]
    public function jOuvreLaListeParDeriveCroissante(): void
    {
        $this->navigateur->appeler('GET', '/projets?tri=derive&ordre=asc');
    }

    #[When('je cherche :texte dans la liste des projets')]
    public function jeCherche(string $texte): void
    {
        $this->navigateur->appeler('GET', '/projets?q=' . rawurlencode($texte));
    }

    #[Then('les projets s\'affichent dans l\'ordre :noms')]
    public function lesProjetsDansLOrdre(string $noms): void
    {
        $affiches = $this->page()->filter('[data-projets] tbody th a')->each(static fn(Crawler $lien): string => $lien->text());
        Verifier::egal(array_map('trim', explode(',', $noms)), $affiches, 'Ordre des projets.');
    }

    #[Then('la colonne :colonne est triée en ordre :sens')]
    public function laColonneEstTriee(string $colonne, string $sens): void
    {
        $entete = $this->page()->filter('th[aria-sort]');
        Verifier::egal(1, $entete->count(), 'Une seule colonne porte aria-sort.');
        Verifier::vrai(str_contains($entete->text(), $colonne), 'La colonne triée est « ' . $colonne . ' ».');
        Verifier::egal($sens, $entete->attr('aria-sort'), 'Sens du tri.');
    }

    #[Then('le projet :nom a pour client :client')]
    public function leProjetAPourClient(string $nom, string $client): void
    {
        Verifier::egal($client, trim($this->ligne($nom)->filter('th .sous-ligne')->text()), 'Client en sous-ligne.');
    }

    #[Then('la dérive du projet :nom est :valeur')]
    public function laDeriveDuProjetEst(string $nom, string $valeur): void
    {
        Verifier::egal($valeur, trim($this->ligne($nom)->filter('[data-derive]')->text()), 'Dérive de ' . $nom . '.');
    }

    #[Then('la dérive du projet :nom n\'a aucune couleur')]
    public function laDeriveSansCouleur(string $nom): void
    {
        Verifier::egal(0, preg_match('/--(critique|a-surveiller|sous-controle)/', (string) $this->ligne($nom)->filter('[data-derive]')->attr('class')), 'Classe de couleur sur la dérive.');
    }

    #[Then('la liste dit :message')]
    public function laListeDit(string $message): void
    {
        Verifier::egal($message, trim(preg_replace('/\s+/u', ' ', $this->page()->filter('[data-recherche-vide]')->text()) ?? ''), 'Message de recherche vide.');
    }

    #[Then('la marge du projet :nom montre le motif de masquage sans chiffre')]
    public function laMargeEstMasquee(string $nom): void
    {
        $marge = $this->ligne($nom)->filter('[data-marge]');
        Verifier::egal('masque', $marge->attr('data-statut'), 'Statut de la marge.');
        Verifier::vrai(str_contains($marge->text(), 'Masqué'), 'La marge dit pourquoi elle est masquée.');
        // Le motif cite le seuil de personnes (un entier) : jamais un pourcentage, un montant ni une valeur décimale.
        Verifier::egal(0, preg_match('/[%€]|\d[\d  ]*[,.]\d/u', $marge->text()), 'Aucune marge ni aucun montant.');
    }

    #[Then('l\'API liste les projets dans l\'ordre :noms')]
    public function lApiListeLesProjets(string $noms): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets');
        $projets = $this->navigateur->reponseJson();
        Verifier::egal(array_map('trim', explode(',', $noms)), array_map(static fn(mixed $projet): mixed => \is_array($projet) ? ($projet['nom'] ?? null) : null, array_values($projets)), 'Ordre des projets de l\'API.');
    }

    private function creer(string $nom, string $chef, string $vendu, string $consomme, ?string $reste): void
    {
        $projet = $this->base->creerProjet($chef, '100000', $vendu, '70000');
        $lot = $this->base->creerLot($projet, $vendu);
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', $consomme);
        if (null !== $reste) {
            $this->base->ajouterResteAFaire($lot, $reste);
        }
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $projet]);
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }

    private function ligne(string $nom): Crawler
    {
        $ligne = $this->page()->filter('[data-projets] tbody tr')->reduce(static fn(Crawler $tr): bool => $nom === trim($tr->filter('th a')->text()));
        Verifier::egal(1, $ligne->count(), 'Une ligne pour le projet ' . $nom . '.');

        return $ligne;
    }
}
