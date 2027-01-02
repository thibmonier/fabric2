<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Domain\Ia;

use App\Projet\Domain\GraviteRisque;
use App\Projet\Domain\Ia\ConsignePreparationPoint;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\PreparationPoint;
use App\Projet\Domain\Ia\Pseudonymiseur;
use App\Projet\Domain\Ia\TypeElementPreparation;
use App\Projet\Domain\Ia\TypeSourcePreparation;
use App\Projet\Domain\Note;
use App\Projet\Domain\Risque;
use App\Projet\Domain\StatutRisque;
use App\Projet\Domain\TypeNote;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-070 CA-1, CA-2, CA-5 : un élément n'existe que s'il cite une note ou un risque du périmètre ; au plus dix.
final class PreparationPointTest extends TestCase
{
    public function testUnElementSourceEstConserveAvecSonLienVersLaSource(): void
    {
        $preparation = PreparationPoint::depuisReponse('[{"type":"decision","texte":"Trancher le fournisseur","source":"N1"},{"type":"risque","texte":"Suivre le retard","source":"R1"}]', $this->consigne(), false);

        self::assertCount(2, $preparation->elements);
        self::assertSame(0, $preparation->ecartes);
        self::assertSame(TypeElementPreparation::Decision, $preparation->elements[0]->type);
        self::assertSame(TypeSourcePreparation::Note, $preparation->elements[0]->source->type);
        self::assertSame('n-1', $preparation->elements[0]->source->id);
        self::assertSame('r-1', $preparation->elements[1]->source->id);
        self::assertFalse($preparation->simulation);
    }

    /** @return iterable<string, array{string}> */
    public static function elementsRejetes(): iterable
    {
        yield 'sans source' => ['{"type":"decision","texte":"Trancher"}'];
        yield 'source vide' => ['{"type":"decision","texte":"Trancher","source":""}'];
        yield 'source inconnue du périmètre' => ['{"type":"decision","texte":"Trancher","source":"N9"}'];
        yield 'source qui n\'est pas une chaîne' => ['{"type":"decision","texte":"Trancher","source":["N1"]}'];
        yield 'type inconnu' => ['{"type":"rumeur","texte":"Trancher","source":"N1"}'];
        yield 'texte vide' => ['{"type":"decision","texte":"  ","source":"N1"}'];
        yield 'texte absent' => ['{"type":"decision","source":"N1"}'];
        yield 'élément qui n\'est pas un objet' => ['"Trancher"'];
    }

    #[DataProvider('elementsRejetes')]
    public function testUnElementSansSourceValideEstEcarteEtCompte(string $element): void
    {
        $preparation = PreparationPoint::depuisReponse('[' . $element . ',{"type":"risque","texte":"Suivre","source":"R1"}]', $this->consigne(), false);

        self::assertCount(1, $preparation->elements);
        self::assertSame(1, $preparation->ecartes);
    }

    public function testAuPlusDixElementsLesSuivantsSontEcartes(): void
    {
        $elements = array_fill(0, 13, '{"type":"point","texte":"À voir","source":"N1"}');

        $preparation = PreparationPoint::depuisReponse('[' . implode(',', $elements) . ']', $this->consigne(), false);

        self::assertCount(PreparationPoint::ELEMENTS_MAX, $preparation->elements);
        self::assertSame(3, $preparation->ecartes);
    }

    public function testUneReponseVideEstUnePreparationSansElement(): void
    {
        $preparation = PreparationPoint::depuisReponse('[]', $this->consigne(), true);

        self::assertSame([], $preparation->elements);
        self::assertSame(0, $preparation->ecartes);
        self::assertTrue($preparation->simulation);
    }

    public function testUneReponseEntouréeDeBaliseDeCodeEstLue(): void
    {
        $preparation = PreparationPoint::depuisReponse("```json\n[{\"type\":\"action\",\"texte\":\"Relancer\",\"source\":\"N1\"}]\n```", $this->consigne(), false);

        self::assertCount(1, $preparation->elements);
    }

    /** @return iterable<string, array{string}> */
    public static function reponsesIllisibles(): iterable
    {
        yield 'vide' => [''];
        yield 'texte libre' => ['Voici ma préparation'];
        yield 'JSON tronqué' => ['[{"type":"decision"'];
        yield 'objet au lieu d\'une liste' => ['{"type":"decision","texte":"a","source":"N1"}'];
        yield 'scalaire' => ['42'];
    }

    #[DataProvider('reponsesIllisibles')]
    public function testUneReponseMalFormeeEstUneErreurDuFournisseurSansSonContenu(string $reponse): void
    {
        try {
            PreparationPoint::depuisReponse($reponse, $this->consigne(), false);
            self::fail('Une réponse illisible devait être refusée.');
        } catch (FournisseurIndisponible $erreur) {
            self::assertStringNotContainsString('Voici', $erreur->getMessage());
        }
    }

    public function testLeTexteDUnElementEstBorne(): void
    {
        $long = str_repeat('é', 500);

        $preparation = PreparationPoint::depuisReponse('[{"type":"point","texte":"' . $long . '","source":"N1"}]', $this->consigne(), false);

        self::assertSame(PreparationPoint::TEXTE_MAX, mb_strlen($preparation->elements[0]->texte));
    }

    private function consigne(): ConsignePreparationPoint
    {
        $note = new Note('n-1', 'p-1', TypeNote::Decision, 'Choisir', 'camille', new \DateTimeImmutable('2026-12-10'));
        $risque = new Risque('r-1', 'p-1', 'Retard', GraviteRisque::Moyenne, 'Relancer', 'camille', new \DateTimeImmutable('2027-02-01'), StatutRisque::Ouvert, 'camille', new \DateTimeImmutable('2026-12-01'));

        return ConsignePreparationPoint::depuis([$note], [$risque], new \DateTimeImmutable('2026-12-16'), new Pseudonymiseur([]));
    }
}
