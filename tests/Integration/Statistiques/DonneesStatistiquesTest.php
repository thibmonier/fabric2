<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Application\RecalculerFaits;
use App\Statistiques\Application\RecalculerFaitsHandler;
use App\Statistiques\Domain\ContratProjets;
use App\Statistiques\Domain\FaitsProjetRepository;
use App\Statistiques\Domain\SourceFaits;
use App\Statistiques\Domain\StatutCalcul;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// TASK-051 sur PostgreSQL réel : sources des faits (temps, reste à faire), contrat du projet, faits recalculables.
final class DonneesStatistiquesTest extends KernelTestCase
{
    use ResetDatabase;

    private BaseProjets $base;
    private \DateTimeImmutable $jour;

    protected function setUp(): void
    {
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->jour = new \DateTimeImmutable('2026-12-28');
    }

    public function testLeConsommeEstLaSommeDesTempsJusqueAuJour(): void
    {
        $projet = $this->base->creerProjet();
        $lot = $this->base->creerLot($projet, '100');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '1.5');
        $this->base->ajouterTemps($projet, $lot, '2026-12-28', '0.5');
        $this->base->ajouterTemps($projet, $lot, '2026-12-29', '9');
        $this->base->ajouterTemps($this->base->creerProjet(), null, '2026-01-05', '7');

        $sommes = $this->source()->sommes($projet, $this->jour);

        self::assertSame('2.00', $sommes?->consomme->enTexte());
    }

    public function testUnProjetSansTempsAUnConsommeNul(): void
    {
        $sommes = $this->source()->sommes($this->base->creerProjet(), $this->jour);

        self::assertNotNull($sommes);
        self::assertSame('0.00', $sommes->consomme->enTexte());
    }

    public function testUnProjetInconnuNAPasDeSommes(): void
    {
        self::assertNull($this->source()->sommes('0194f1c2-0001-7000-8000-0000000000ff', $this->jour));
        self::assertNull($this->source()->sommes('pas-un-uuid', $this->jour));
    }

    public function testLeResteAFaireEstLaDerniereSaisieDeChaqueLot(): void
    {
        $projet = $this->base->creerProjet();
        $lot1 = $this->base->creerLot($projet, '60');
        $lot2 = $this->base->creerLot($projet, '40');
        $this->base->ajouterResteAFaire($lot1, '30', '2026-12-01T09:00:00+01:00');
        $this->base->ajouterResteAFaire($lot1, '20', '2026-12-10T09:00:00+01:00');
        $this->base->ajouterResteAFaire($lot2, '24.5', '2026-12-10T09:00:00+01:00');

        $sommes = $this->source()->sommes($projet, $this->jour);

        self::assertSame('44.50', $sommes?->resteAFaire?->enTexte());
    }

    public function testLeResteAFaireParProfilSAdditionneParLot(): void
    {
        $projet = $this->base->creerProjet();
        $lot = $this->base->creerLot($projet, '60');
        $this->base->ajouterResteAFaire($lot, '8', '2026-12-01T09:00:00+01:00', 'dev');
        $this->base->ajouterResteAFaire($lot, '5', '2026-12-02T09:00:00+01:00', 'dev');
        $this->base->ajouterResteAFaire($lot, '3', '2026-12-02T09:00:00+01:00', 'archi');

        self::assertSame('8.00', $this->source()->sommes($projet, $this->jour)?->resteAFaire?->enTexte());
    }

    public function testUneSaisieApresLeJourNEstPasComptee(): void
    {
        $projet = $this->base->creerProjet();
        $lot = $this->base->creerLot($projet, '60');
        $this->base->ajouterResteAFaire($lot, '30', '2026-12-01T09:00:00+01:00');
        $this->base->ajouterResteAFaire($lot, '1', '2026-12-29T00:00:00+01:00');

        self::assertSame('30.00', $this->source()->sommes($projet, $this->jour)?->resteAFaire?->enTexte());
    }

    public function testUneSaisieDuSoirDuJourEstComptee(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterResteAFaire($this->base->creerLot($projet, '60'), '12', '2026-12-28T23:59:00+01:00');

        self::assertSame('12.00', $this->source()->sommes($projet, $this->jour)?->resteAFaire?->enTexte());
    }

    public function testUnLotSansResteAFaireRendLeResteAFaireNonSaisi(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterResteAFaire($this->base->creerLot($projet, '60'), '30');
        $this->base->creerLot($projet, '40');

        self::assertNull($this->source()->sommes($projet, $this->jour)?->resteAFaire);
    }

    public function testUnProjetSansLotNAPasDeResteAFaire(): void
    {
        self::assertNull($this->source()->sommes($this->base->creerProjet(), $this->jour)?->resteAFaire);
    }

    public function testLeContratReprendLeVenduLeMontantEtLeBudgetRevise(): void
    {
        $projet = $this->base->creerProjet(montantContrat: '94500', budgetJoursRevise: '135');
        $this->base->creerLot($projet, '100');
        $this->base->creerLot($projet, '20.5');
        $this->base->creerLot($projet, null);

        $contrat = $this->service(ContratProjets::class)->contrat($projet);

        self::assertSame('120.50', $contrat?->venduJours->enTexte());
        self::assertSame('94500.00', $contrat->montantContrat);
        self::assertSame('135.00', $contrat->budgetRevise?->enTexte());
    }

    public function testLeContratDUnProjetSansLotNiMontantEstVide(): void
    {
        $contrat = $this->service(ContratProjets::class)->contrat($this->base->creerProjet());

        self::assertSame('0.00', $contrat?->venduJours->enTexte());
        self::assertNull($contrat->montantContrat);
        self::assertNull($contrat->budgetRevise);
    }

    public function testRecalculerPersisteLeFaitPuisLeRemplaceSansDoublon(): void
    {
        $projet = $this->base->creerProjet();
        $lot = $this->base->creerLot($projet, '100');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');
        $handler = $this->service(RecalculerFaitsHandler::class);

        $handler(new RecalculerFaits($projet, $this->jour));
        $this->base->ajouterResteAFaire($lot, '44.5');
        $handler(new RecalculerFaits($projet, $this->jour));
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        $fait = $this->service(FaitsProjetRepository::class)->trouver($projet, $this->jour);
        self::assertSame('98.00', $fait?->consomme()->enTexte());
        self::assertSame('44.50', $fait->resteAFaire()?->enTexte());
        self::assertSame(StatutCalcul::Complet, $fait->statut());
        self::assertSame(1, self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM fait_quotidien_projet'));
    }

    public function testLesIndicateursDeBoutEnBout(): void
    {
        $projet = $this->base->creerProjet(montantContrat: '94500', budgetJoursRevise: '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');
        $this->base->ajouterResteAFaire($lot, '44.5');

        $indicateurs = $this->service(IndicateursProjetHandler::class)($projet);

        self::assertSame('142.50', $indicateurs->atterrissage->valeur);
        self::assertSame('7.50', $indicateurs->derive->valeur);
        self::assertSame('68.77', $indicateurs->avancement->valeur);
    }

    private function source(): SourceFaits
    {
        return $this->service(SourceFaits::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $classe
     *
     * @return T
     */
    private function service(string $classe): object
    {
        $service = self::getContainer()->get('test.' . $classe);
        self::assertInstanceOf($classe, $service);

        return $service;
    }

    public function testLeContratPorteLeCoutPrevuEtLesAchats(): void
    {
        $avec = $this->base->creerProjet(montantContrat: '100000', coutPrevu: '70000.50', achats: '1500');
        $sans = $this->base->creerProjet();

        $contrat = self::getContainer()->get(ContratProjets::class)->contrat($avec);
        $vide = self::getContainer()->get(ContratProjets::class)->contrat($sans);

        self::assertNotNull($contrat);
        self::assertNotNull($vide);
        self::assertSame('70000.50', $contrat->coutPrevu?->enTexte());
        self::assertSame('1500.00', $contrat->achats?->enTexte());
        self::assertNull($vide->coutPrevu);
        self::assertNull($vide->achats);
    }
}
