<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\EnregistrerPointHebdo\CotationSaisie;
use App\Projet\Application\ProposerSynthese\ProposerSynthese;
use App\Projet\Application\ProposerSynthese\ProposerSyntheseHandler;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\IaDesactivee;
use App\Projet\Domain\Ia\PlafondIaAtteint;
use App\Projet\Domain\PointHebdoInvalide;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\IaEnMemoire;
use PHPUnit\Framework\TestCase;

// US-025 : CA-1 (proposition), CA-3 (texte envoyé), CA-4 (fonction coupée), CA-5 (plafond).
final class ProposerSyntheseHandlerTest extends TestCase
{
    private IaEnMemoire $ia;
    private HorlogeFixe $horloge;
    private ProposerSyntheseHandler $handler;

    protected function setUp(): void
    {
        $this->ia = new IaEnMemoire();
        $this->ia->personnes = ['Alice Martin' => 'amartin'];
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2026-12-30T10:00:00+01:00'));
        $this->handler = new ProposerSyntheseHandler($this->ia, $this->ia, $this->ia, $this->ia, $this->horloge);
    }

    public function testLaPropositionEstRendueSansRienEnregistrerDansLePoint(): void
    {
        $proposition = ($this->handler)($this->commande());

        self::assertSame('Proposition de synthèse.', $proposition->texte);
        self::assertSame(1, \count($this->ia->appels));
        self::assertSame('ok', $this->ia->appels[0]['resultat']);
    }

    public function testLeTexteEnvoyeContientLeCodeJamaisLeNomEtAucunChiffre(): void
    {
        ($this->handler)($this->commande('Alice Martin attend 12 jours'));

        $envoye = $this->ia->recues[0]->donnees;
        self::assertStringContainsString('amartin', $envoye);
        self::assertStringNotContainsString('Alice', $envoye);
        self::assertSame(0, preg_match('/\d/', $envoye));
    }

    public function testLesCodesDeLaPropositionSontRestituesEnVraisNoms(): void
    {
        $this->ia->reponseSynthese = 'amartin tient le planning.';

        $proposition = ($this->handler)($this->commande());

        self::assertSame('Alice Martin tient le planning.', $proposition->texte);
    }

    public function testLeJournalNeGardeAucunContenu(): void
    {
        ($this->handler)($this->commande('Alice Martin attend 12 jours'));

        self::assertSame(['profil', 'appeleLe', 'tailleEntree', 'dureeMs', 'resultat'], array_keys($this->ia->appels[0]));
        self::assertSame('camille-cp', $this->ia->appels[0]['profil']);
        self::assertGreaterThan(0, $this->ia->appels[0]['tailleEntree']);
    }

    public function testFonctionCoupeeRefuseSansAppeler(): void
    {
        $this->ia->active = false;

        $this->expectException(IaDesactivee::class);
        try {
            ($this->handler)($this->commande());
        } finally {
            self::assertSame([], $this->ia->recues);
            self::assertSame([], $this->ia->appels);
        }
    }

    public function testLePlafondAtteintRefuseSansEnvoyerLAppel(): void
    {
        $this->remplirJournal(20);

        $this->expectException(PlafondIaAtteint::class);
        try {
            ($this->handler)($this->commande());
        } finally {
            self::assertSame([], $this->ia->recues);
        }
    }

    public function testAvecDixNeufAppelsDuJourLaVingtiemeDemandePasse(): void
    {
        $this->remplirJournal(19);

        ($this->handler)($this->commande());

        self::assertSame(1, \count($this->ia->recues));
    }

    public function testLesAppelsDeLaVeilleEtDUnAutreProfilNeComptentPas(): void
    {
        $this->remplirJournal(20, 'autre-cp');
        $this->remplirJournal(20, 'camille-cp', new \DateTimeImmutable('2026-12-29T23:59:00+01:00'));

        ($this->handler)($this->commande());

        self::assertSame(1, \count($this->ia->recues));
    }

    public function testUneErreurDuFournisseurEstJournaliseeEtRemonteeSansContenu(): void
    {
        $this->ia->enPanne = true;

        try {
            ($this->handler)($this->commande());
            self::fail('Le fournisseur indisponible devait remonter.');
        } catch (FournisseurIndisponible) {
            self::assertSame('echec', $this->ia->appels[0]['resultat']);
        }
    }

    public function testUnPointInvalideEstRefuseSansAppel(): void
    {
        $this->expectException(PointHebdoInvalide::class);

        ($this->handler)(new ProposerSynthese('camille-cp', 'vert', null, [new CotationSaisie('delais', 'vert', 'stable')], null));
    }

    // Sécurité 4 : la ligne du journal est réservée AVANT l'appel (des demandes simultanées ne dépassent pas le plafond) puis terminée.
    public function testLaLigneDuJournalEstReserveeAvantLAppelPuisTerminee(): void
    {
        ($this->handler)($this->commande());

        self::assertSame(1, $this->ia->entreesPendantAppel);
        self::assertSame(1, \count($this->ia->appels));
        self::assertSame('ok', $this->ia->appels[0]['resultat']);
    }

    public function testLesAppelsEnCoursComptentDansLePlafond(): void
    {
        for ($i = 0; $i < 20; ++$i) {
            $this->ia->reserver('camille-cp', new \DateTimeImmutable('2026-12-30T09:00:00+01:00'), new \DateTimeImmutable('2026-12-30T00:00:00+01:00'), 20, 10);
        }

        $this->expectException(PlafondIaAtteint::class);
        ($this->handler)($this->commande());
    }

    // Sécurité 2 : texte libre borné avant tout appel à l'IA.
    /** @return iterable<string, array{string}> */
    public static function champsLibres(): iterable
    {
        yield 'justification' => ['justification'];
        yield 'notes' => ['notes'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('champsLibres')]
    public function testUnTexteLibreDeDeuxMilleUnCaracteresEstRefuseSansAppel(string $champ): void
    {
        $commande = new ProposerSynthese('camille-cp', 'orange', 'justification' === $champ ? str_repeat('é', 2001) : null, $this->commande()->cotations, 'notes' === $champ ? str_repeat('é', 2001) : null);

        try {
            ($this->handler)($commande);
            self::fail('Le texte trop long devait être refusé.');
        } catch (PointHebdoInvalide $erreur) {
            self::assertSame($champ, $erreur->champ);
            self::assertStringContainsString('2000', $erreur->getMessage());
        }
        self::assertSame([], $this->ia->recues);
        self::assertSame([], $this->ia->appels);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('champsLibres')]
    public function testUnTexteLibreDeDeuxMilleCaracteresPasse(string $champ): void
    {
        $commande = new ProposerSynthese('camille-cp', 'orange', 'justification' === $champ ? str_repeat('é', 2000) : null, $this->commande()->cotations, 'notes' === $champ ? str_repeat('é', 2000) : null);

        ($this->handler)($commande);

        self::assertSame(1, \count($this->ia->recues));
    }

    private function remplirJournal(int $nombre, string $profil = 'camille-cp', ?\DateTimeImmutable $quand = null): void
    {
        for ($i = 0; $i < $nombre; ++$i) {
            $this->ia->remplir($profil, $quand ?? new \DateTimeImmutable('2026-12-30T08:00:00+01:00'), 1);
        }
    }

    private function commande(?string $notes = null): ProposerSynthese
    {
        return new ProposerSynthese('camille-cp', 'orange', 'Retard de 3 semaines', [
            new CotationSaisie('delais', 'orange', 'baisse'),
            new CotationSaisie('perimetre_qualite', 'vert', 'stable'),
            new CotationSaisie('budget', 'vert', 'stable'),
            new CotationSaisie('relation_client', 'vert', 'hausse'),
        ], $notes);
    }
}
