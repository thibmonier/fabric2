<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

// Étapes de US-011 à US-013 : point hebdomadaire par l'API (phrases préfixées par l'écran pour éviter les ambiguïtés).
final class PointHebdoContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    /** @var array<string, mixed> */
    private array $corps = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur le point hebdomadaire, un projet :nom de :chef avec :consomme j consommés et :reste j de reste à faire')]
    public function unProjet(string $nom, string $chef, string $consomme, string $reste): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef, '94500', '135');
        $lot = $this->base->creerLot($this->projets[$nom], '135');
        $this->base->ajouterTemps($this->projets[$nom], $lot, '2026-01-05', $consomme);
        $this->base->ajouterResteAFaire($lot, str_replace(',', '.', $reste));
    }

    #[Given('sur le point hebdomadaire, le projet :nom a un point de la semaine précédente avec la note :note')]
    public function unPointPrecedent(string $nom, string $note): void
    {
        $this->connexion->insert('point_hebdo', [
            'id' => Uuid::v7()->toRfc4122(),
            'projet_id' => $this->projet($nom),
            'semaine' => (new \DateTimeImmutable('monday last week', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'),
            'synthese' => $note,
            'saisi_par' => 'camille-cp',
            'saisi_le' => '2026-12-21T09:00:00+01:00',
        ]);
    }

    #[When('sur le point hebdomadaire, j\'ouvre le nouveau point du projet :nom')]
    public function jOuvreLeNouveauPoint(string $nom): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->projet($nom) . '/points-hebdo/nouveau');
        $this->corps = 200 === $this->navigateur->reponse()->getStatusCode() ? $this->navigateur->reponseJson() : [];
    }

    #[When('sur le point hebdomadaire, j\'enregistre le point du projet :nom avec la note :note')]
    public function jEnregistreLePoint(string $nom, string $note): void
    {
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->projet($nom) . '/points-hebdo', json: json_encode(['synthese' => $note], JSON_THROW_ON_ERROR));
        $this->corps = $this->navigateur->reponseJson();
    }

    #[Then('sur le point hebdomadaire, la note reprise est :note')]
    public function laNoteReprise(string $note): void
    {
        $valeurs = $this->corps['valeurs'] ?? null;
        Verifier::egal($note, \is_array($valeurs) ? $valeurs['synthese'] : null, 'Note reprise de la semaine précédente.');
    }

    #[Then('sur le point hebdomadaire, aucune valeur précédente n\'est reprise')]
    public function aucuneValeurPrecedente(): void
    {
        Verifier::egal(null, $this->corps['precedent'] ?? null, 'Point précédent.');
        Verifier::egal(['synthese' => null], $this->corps['valeurs'] ?? null, 'Valeurs préremplies.');
    }

    #[Then('sur le point hebdomadaire, les chiffres préremplis sont :consomme, :reste et :atterrissage')]
    public function lesChiffresPrerempli(string $consomme, string $reste, string $atterrissage): void
    {
        Verifier::egal(['consomme' => $consomme, 'resteAFaire' => $reste, 'atterrissage' => $atterrissage], $this->corps['chiffres'] ?? null, 'Chiffres importés.');
    }

    #[Then('sur le point hebdomadaire, le refus cite le point existant')]
    public function leRefusCiteLePointExistant(): void
    {
        $id = $this->connexion->fetchOne('SELECT id FROM point_hebdo');
        $detail = $this->corps['detail'] ?? null;
        Verifier::vrai(\is_string($id) && \is_string($detail) && str_contains($detail, $id), 'Le refus cite le point existant.');
    }

    #[Then('sur le point hebdomadaire, le projet :nom compte :nombre point(s)')]
    public function leProjetCompte(string $nom, int $nombre): void
    {
        $total = $this->connexion->fetchOne('SELECT COUNT(*) FROM point_hebdo WHERE projet_id = :p', ['p' => $this->projet($nom)]);
        Verifier::egal($nombre, \is_numeric($total) ? (int) $total : -1, 'Points du projet.');
    }

    private function projet(string $nom): string
    {
        return $this->projets[$nom] ?? throw new \LogicException('Projet inconnu : ' . $nom);
    }
}
