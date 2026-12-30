<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Infrastructure\Float;

use App\Integration\Domain\VerbeInterdit;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\ResponseStreamInterface;

/** Décorateur : seul GET atteint le transport, tout autre verbe est refusé avant l'envoi (ADR-010, CA-4). */
final readonly class ClientGetSeulement implements HttpClientInterface
{
    public function __construct(private HttpClientInterface $client) {}

    /** @param array<string, mixed> $options */
    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        if ('GET' !== strtoupper($method)) {
            throw VerbeInterdit::pour(strtoupper($method));
        }

        return $this->client->request('GET', $url, $options);
    }

    public function stream(ResponseInterface|iterable $responses, ?float $timeout = null): ResponseStreamInterface
    {
        return $this->client->stream($responses, $timeout);
    }

    /** @param array<string, mixed> $options */
    public function withOptions(array $options): static
    {
        return new self($this->client->withOptions($options));
    }
}
