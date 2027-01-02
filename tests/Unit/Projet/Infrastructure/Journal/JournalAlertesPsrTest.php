<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Infrastructure\Journal;

use App\Projet\Infrastructure\Journal\JournalAlertesPsr;
use App\Tests\Support\Projet\JournalPsrEnMemoire;
use PHPUnit\Framework\TestCase;

// US-056 CA-2, CA-4 : le retard est journalisé au niveau critique, l'échec d'un projet au niveau erreur, sans donnée personnelle.
final class JournalAlertesPsrTest extends TestCase
{
    private JournalPsrEnMemoire $recepteur;
    private JournalAlertesPsr $journal;

    protected function setUp(): void
    {
        $this->recepteur = new JournalPsrEnMemoire();
        $this->journal = new JournalAlertesPsr($this->recepteur);
    }

    public function testUnRetardDe25HeuresEstCritiqueAvecLeNombreDHeuresSeulement(): void
    {
        $this->journal->controleEnRetard(25);

        self::assertSame([['critical', 'Aucun contrôle des alertes réussi depuis 25 h.', ['heures' => 25]]], $this->recepteur->lignes);
    }

    public function testSansControleReussiLeMessageNInventeAucuneDuree(): void
    {
        $this->journal->controleEnRetard(null);

        self::assertSame([['critical', 'Aucun contrôle des alertes réussi enregistré.', []]], $this->recepteur->lignes);
    }

    public function testUneSanteNonEnregistreeNeJournaliseQueLeProjet(): void
    {
        $this->journal->santeNonEnregistree('0194f1c2-0001-7000-8000-00000000000b');

        self::assertSame([['warning', 'Santé calculée non enregistrée : aucun fait du jour.', ['projet' => '0194f1c2-0001-7000-8000-00000000000b']]], $this->recepteur->lignes);
    }

    public function testUnEchecNeJournaliseQueLeProjetEtLaClasseDeLException(): void
    {
        $this->journal->evaluationEnEchec('0194f1c2-0001-7000-8000-00000000000b', \RuntimeException::class);

        self::assertSame([['error', 'Évaluation des alertes en échec.', ['projet' => '0194f1c2-0001-7000-8000-00000000000b', 'exception' => \RuntimeException::class]]], $this->recepteur->lignes);
    }
}
