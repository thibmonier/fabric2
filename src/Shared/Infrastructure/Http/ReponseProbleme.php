<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\HttpFoundation\JsonResponse;

// Erreur API au format RFC 9457, sans trace d'exécution ni détail interne.
final class ReponseProbleme extends JsonResponse
{
    public function __construct(int $statut, string $type, string $titre, ?string $detail = null)
    {
        parent::__construct(null, $statut, ['Content-Type' => 'application/problem+json']);

        $this->encodingOptions = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        $this->setData(array_filter(
            ['type' => $type, 'title' => $titre, 'status' => $statut, 'detail' => $detail],
            static fn(mixed $valeur): bool => null !== $valeur,
        ));
    }

    public static function nonAuthentifie(): self
    {
        return new self(401, '/problemes/non-authentifie', 'Authentification requise', 'Ouvrez une session pour appeler cette ressource.');
    }

    public static function tropDeRequetes(): self
    {
        $reponse = new self(429, '/problemes/trop-de-requetes', 'Trop de requêtes', 'Trop de tentatives : patientez une minute avant de recommencer.');
        $reponse->headers->set('Retry-After', '60');

        return $reponse;
    }

    public static function introuvable(): self
    {
        return new self(404, '/problemes/introuvable', 'Ressource introuvable');
    }
}
