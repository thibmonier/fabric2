<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\ResultatControle;
use Behat\Behat\Context\Context;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-056 : bandeau « contrôle en retard » de l'accueil de l'administrateur, parité avec GET /api/v1/alertes/controle.
// Toutes les phrases commencent par « sur le contrôle des alertes » : elles ne se confondent pas avec celles des autres écrans.
final class ControleAlertesContext implements Context
{
    public function __construct(private readonly Navigateur $navigateur, private readonly ControlesAlertesRepository $controles, private readonly Connection $connexion) {}

    /** Les contrôles ne sont pas dans le mapping ORM : la purge des profils ne les vide pas, un scénario ne doit pas hériter de ceux du précédent. */
    #[BeforeScenario]
    public function purgerLesControles(): void
    {
        $this->connexion->executeStatement('DELETE FROM controle_alertes');
    }

    #[Given('sur le contrôle des alertes, le dernier contrôle réussi a fini le :instant')]
    public function unControleReussi(string $instant): void
    {
        $fin = new \DateTimeImmutable($instant);
        $this->controles->enregistrer(new ControleAlertes($this->controles->identifiantSuivant(), $fin->modify('-5 seconds'), $fin, 3, 0, ResultatControle::Reussi));
    }

    #[When('sur le contrôle des alertes, j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
    }

    #[Then('sur le contrôle des alertes, le bandeau dit :texte')]
    public function leBandeauDit(string $texte): void
    {
        $bandeau = $this->page()->filter('[data-controle-en-retard]');
        Verifier::egal(1, $bandeau->count(), 'Le bandeau de retard est affiché.');
        Verifier::egal('alert', $bandeau->attr('role'), 'Le bandeau est annoncé par role="alert".');
        Verifier::vrai(str_contains((string) preg_replace('/\s+/u', ' ', $bandeau->text()), $texte), 'Le bandeau dit « ' . $texte . ' ».');
    }

    #[Then('sur le contrôle des alertes, aucun bandeau de retard n\'est affiché')]
    public function aucunBandeau(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-controle-en-retard]')->count(), 'Aucun bandeau de retard.');
    }

    #[Then('sur le contrôle des alertes, l\'API dit :retard avec :heures heures de retard')]
    public function lApiDit(string $retard, string $heures): void
    {
        $this->navigateur->appeler('GET', '/api/v1/alertes/controle');
        $api = $this->navigateur->reponseJson();
        Verifier::egal(['true' === $retard, '' === $heures ? null : (int) $heures], [$api['enRetard'] ?? null, $api['heuresDeRetard'] ?? null], 'L\'API dit la même chose que le bandeau.');
    }

    private function page(): Crawler
    {
        return $this->navigateur->client()->getCrawler();
    }
}
