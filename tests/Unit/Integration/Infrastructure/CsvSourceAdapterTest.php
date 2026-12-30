<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Infrastructure;

use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Csv\CsvSourceAdapter;
use PHPUnit\Framework\TestCase;

final class CsvSourceAdapterTest extends TestCase
{
    private string $chemin;

    protected function setUp(): void
    {
        $this->chemin = tempnam(sys_get_temp_dir(), 'csv') ?: throw new \RuntimeException('tempnam');
    }

    protected function tearDown(): void
    {
        @unlink($this->chemin);
    }

    public function testLeFichierEstLuLigneParLigneAvecLeurNumero(): void
    {
        $this->ecrire("cle_source;nom\nK1;Client Alpha\n\nK2;\"Client; Beta\"\n");

        $lot = $this->adapter()->lire($this->chemin, 'csv_everwin', TypeObjet::Clients);
        $lignes = iterator_to_array($lot->lignes, false);

        self::assertSame('csv_everwin', $lot->source);
        self::assertSame(TypeObjet::Clients, $lot->type);
        self::assertCount(2, $lignes);
        self::assertSame(2, $lignes[0]->numero);
        self::assertSame(['cle_source' => 'K1', 'nom' => 'Client Alpha'], $lignes[0]->valeurs);
        self::assertSame('Client; Beta', $lignes[1]->valeur('nom'));
        self::assertSame(4, $lignes[1]->numero);
    }

    // US-008 : les colonnes ajoutées au format (coût prévu, achats, profil) restent facultatives pour les fichiers déjà exportés.
    public function testUnFichierDeProjetsSansLesColonnesDeUs008EstAccepte(): void
    {
        $this->ecrire("cle_source;code;nom;client;type;chef_projet;montant_contrat;debut;fin_prevue\nP1;PRJ-1;Refonte;K1;forfait;camille-cp;1000;;\n");

        $lignes = iterator_to_array($this->adapter()->lire($this->chemin, 's', TypeObjet::Projets)->lignes, false);

        self::assertCount(1, $lignes);
        self::assertSame('', $lignes[0]->valeur('cout_prevu'));
    }

    public function testUneColonneObligatoireManquanteRejetteToujoursLeFichier(): void
    {
        $this->ecrire("cle_source;code;nom;client;type;chef_projet;cout_prevu\nP1;PRJ-1;Refonte;K1;forfait;camille-cp;1\n");

        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('montant_contrat');

        $this->adapter()->verifier($this->chemin, TypeObjet::Projets);
    }

    public function testLOrdreDesColonnesEtLesColonnesEnPlusSontTolerees(): void
    {
        $this->ecrire("\u{FEFF}nom;extra;cle_source\r\nAlpha;x;K1\r\n");

        $lignes = iterator_to_array($this->adapter()->lire($this->chemin, 's', TypeObjet::Clients)->lignes, false);

        self::assertSame('K1', $lignes[0]->cleSource());
        self::assertSame('Alpha', $lignes[0]->valeur('nom'));
    }

    public function testUneLigneCourteEstCompleteeParDesCellulesVides(): void
    {
        $this->ecrire("cle_source;nom\nK1\n");

        $lignes = iterator_to_array($this->adapter()->lire($this->chemin, 's', TypeObjet::Clients)->lignes, false);

        self::assertSame('', $lignes[0]->valeur('nom'));
    }

    public function testDesEnTetesManquantsSontRefuses(): void
    {
        $this->ecrire("cle_source,nom\nK1,Alpha\n");

        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('En-têtes manquants : cle_source, nom. Le séparateur attendu est « ; ».');

        $this->adapter()->verifier($this->chemin, TypeObjet::Clients);
    }

    public function testLEnTeteDUnAutreTypeEstRefuse(): void
    {
        $this->ecrire("cle_source;nom\nK1;Alpha\n");

        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('jour, jours');

        $this->adapter()->verifier($this->chemin, TypeObjet::Temps);
    }

    public function testUnFichierDePlusDe10MoEstRefuse(): void
    {
        $this->ecrire("cle_source;nom\n");
        $fichier = new \SplFileObject($this->chemin, 'r+');
        $fichier->ftruncate(FichierInvalide::TAILLE_MAX_OCTETS + 1);

        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('10 Mo');

        $this->adapter()->verifier($this->chemin, TypeObjet::Clients);
    }

    public function testUnFichierDeExactement10MoEstAccepte(): void
    {
        $this->ecrire("cle_source;nom\n");
        $fichier = new \SplFileObject($this->chemin, 'r+');
        $fichier->ftruncate(FichierInvalide::TAILLE_MAX_OCTETS);

        $this->adapter()->verifier($this->chemin, TypeObjet::Clients);

        $this->addToAssertionCount(1);
    }

    public function testUnFichierVideOuAbsentEstIllisible(): void
    {
        $this->ecrire('');
        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('illisible');

        $this->adapter()->verifier($this->chemin, TypeObjet::Clients);
    }

    public function testUnFichierAbsentEstIllisible(): void
    {
        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('illisible');

        $this->adapter()->verifier($this->chemin . '.absent', TypeObjet::Clients);
    }

    public function testUnEnTeteNonUtf8EstRefuse(): void
    {
        $this->ecrire("cle_source;nom\xE9\nK1;A\n");

        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('UTF-8');

        $this->adapter()->verifier($this->chemin, TypeObjet::Clients);
    }

    public function testUneLigneNonUtf8InterrompTouteLaLecture(): void
    {
        $this->ecrire("cle_source;nom\nK1;caf\xE9\n");

        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('UTF-8');

        iterator_to_array($this->adapter()->lire($this->chemin, 's', TypeObjet::Clients)->lignes, false);
    }

    public function testUneLigneDemesureeInterrompTouteLaLecture(): void
    {
        $this->ecrire("cle_source;nom\nK1;" . str_repeat('x', 200_000) . "\n");

        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('ligne');

        iterator_to_array($this->adapter()->lire($this->chemin, 's', TypeObjet::Clients)->lignes, false);
    }

    public function testUnEnTeteDemesureEstRefuse(): void
    {
        $this->ecrire('cle_source;' . str_repeat('x', 200_000) . "\nK1;A\n");

        $this->expectException(FichierInvalide::class);

        $this->adapter()->verifier($this->chemin, TypeObjet::Clients);
    }

    private function ecrire(string $contenu): void
    {
        file_put_contents($this->chemin, $contenu);
    }

    private function adapter(): CsvSourceAdapter
    {
        return new CsvSourceAdapter();
    }
}
