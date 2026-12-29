<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\EnregistrerPointHebdo\CotationSaisie;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdo;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdoHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, PointHebdoApi> */
final readonly class EnregistrerPointHebdoProcessor implements ProcessorInterface
{
    public function __construct(
        private DroitProjets $droit,
        private AuteurConnecte $auteur,
        private VoirProjetHandler $voir,
        private EnregistrerPointHebdoHandler $enregistrer,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PointHebdoApi
    {
        $id = $uriVariables['projetId'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
            $this->droit->exigerSaisirPointHebdo($projet);
            $corps = $this->corps($context['request'] ?? null);

            return PointHebdoApi::depuis(($this->enregistrer)(new EnregistrerPointHebdo($projet->id, $corps['synthese'], $this->auteur->code(), $corps['statutGlobal'], $corps['justification'], $corps['cotations'], $corps['confianceJalon'], $corps['dateJalon'])));
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (PointHebdoDejaEnregistre $erreur) {
            throw new ConflictHttpException($erreur->getMessage(), $erreur);
        } catch (PointHebdoInvalide $erreur) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : %s', $erreur->champ, $erreur->getMessage()), $erreur);
        }
    }

    /** @return array{synthese: ?string, statutGlobal: string, justification: ?string, cotations: list<CotationSaisie>, confianceJalon: ?int, dateJalon: ?string} */
    private function corps(mixed $requete): array
    {
        if (!$requete instanceof Request) {
            throw new BadRequestHttpException('Requête JSON attendue.');
        }
        try {
            $donnees = $requete->toArray();
        } catch (\Throwable $erreur) {
            throw new UnprocessableEntityHttpException('Corps JSON invalide.', $erreur);
        }

        return [
            'synthese' => self::texteFacultatif($donnees, 'synthese'),
            'statutGlobal' => self::texteObligatoire($donnees, 'statutGlobal'),
            'justification' => self::texteFacultatif($donnees, 'justification'),
            'cotations' => $this->cotations($donnees['cotations'] ?? null),
            'confianceJalon' => self::entierFacultatif($donnees, 'confianceJalon'),
            'dateJalon' => self::texteFacultatif($donnees, 'dateJalon'),
        ];
    }

    /** @return list<CotationSaisie> */
    private function cotations(mixed $brutes): array
    {
        if (!\is_array($brutes)) {
            throw new UnprocessableEntityHttpException('Champ « cotations » : obligatoire (une cotation par axe).');
        }
        $cotations = [];
        foreach ($brutes as $brute) {
            if (!\is_array($brute) || !\is_string($brute['axe'] ?? null) || !\is_string($brute['niveau'] ?? null) || !\is_string($brute['tendance'] ?? null)) {
                throw new UnprocessableEntityHttpException('Champ « cotations » : chaque cotation porte un axe, un niveau et une tendance (texte).');
            }
            $cotations[] = new CotationSaisie($brute['axe'], $brute['niveau'], $brute['tendance']);
        }

        return $cotations;
    }

    /** @param array<array-key, mixed> $donnees */
    private static function entierFacultatif(array $donnees, string $champ): ?int
    {
        $valeur = $donnees[$champ] ?? null;
        if (null !== $valeur && !\is_int($valeur)) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : nombre entier attendu.', $champ));
        }

        return $valeur;
    }

    /** @param array<array-key, mixed> $donnees */
    private static function texteObligatoire(array $donnees, string $champ): string
    {
        return self::texteFacultatif($donnees, $champ) ?? throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : obligatoire.', $champ));
    }

    /** @param array<array-key, mixed> $donnees */
    private static function texteFacultatif(array $donnees, string $champ): ?string
    {
        $valeur = $donnees[$champ] ?? null;
        if (null !== $valeur && !\is_string($valeur)) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : texte attendu.', $champ));
        }

        return $valeur;
    }
}
