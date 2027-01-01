<?php

declare(strict_types=1);

// Story: US-016, US-017

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\Alertes\AlerteExpliquee;

/** Alertes ouvertes du périmètre de la personne connectée (les plus graves d'abord, puis les plus anciennes) et détail d'une alerte. Mêmes handlers et mêmes droits que les écrans. */
#[ApiResource(
    uriTemplate: '/alertes',
    shortName: 'Alerte',
    operations: [
        new GetCollection(
            provider: AlerteProvider::class,
            paginationEnabled: false,
            openapi: new Operation(
                summary: 'Alertes ouvertes de mes projets, classées par gravité puis par ancienneté, chacune avec sa règle, sa valeur, son seuil et l\'action proposée',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '403' => new Response('Profil sans accès aux projets (administrateur) : problème RFC 9457.'),
                ],
            ),
        ),
        new Get(
            uriTemplate: '/alertes/{id}',
            // « controle » est la route littérale de l'état du contrôle (ControleAlertesApi), pas un identifiant d'alerte.
            requirements: ['id' => '(?!controle$)[^/]+'],
            provider: AlerteProvider::class,
            openapi: new Operation(
                summary: 'Une alerte, ouverte ou close, expliquée',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Alerte d\'un projet hors du périmètre de la personne connectée : problème RFC 9457.'),
                    '404' => new Response('Alerte inconnue : problème RFC 9457.'),
                ],
            ),
        ),
    ],
)]
final readonly class AlerteApi
{
    /**
     * @param string                                $niveau `rouge` (critique) ou `orange` (à surveiller)
     * @param ?string                               $valeur valeur constatée, décimale en texte avec un point (jours ou % selon `unite`)
     * @param array{code: string, libelle: string} $action action proposée ; `code` : reste_a_faire, echeancier, point_hebdo ou projet
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $projetId,
        public string $projetNom,
        public string $client,
        public string $regle,
        public string $regleLibelle,
        public string $description,
        public string $niveau,
        public string $niveauLibelle,
        public ?string $valeur,
        public ?string $seuil,
        public ?string $unite,
        public string $valeurTexte,
        public string $seuilTexte,
        public ?string $detail,
        public string $effet,
        public array $action,
        public string $ouverteLe,
        public ?string $closeLe,
    ) {}

    public static function depuis(AlerteExpliquee $e): self
    {
        $a = $e->alerte;
        $x = $e->explication;

        return new self(
            $a->id,
            $a->projetId,
            $a->projetNom,
            $a->client,
            $a->regle,
            $x->regle,
            $x->description,
            $a->niveau->value,
            $a->niveau->libelle(),
            $a->valeur,
            $a->seuil,
            $a->unite,
            $x->valeur,
            $x->seuil,
            $a->detail,
            $x->effet,
            ['code' => $x->action, 'libelle' => $x->actionLibelle],
            $a->ouverteLe->format(\DATE_ATOM),
            $a->closeLe?->format(\DATE_ATOM),
        );
    }
}
