<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

class PostFetcher
{
    private string $baseUrl = 'https://proof.moneymediagroup.co.uk/api';

    public function __construct(
        private HttpClientInterface $client,
        private LoggerInterface $logger
    ) {}

    public function fetchPosts(int $page = 1): array
    {
        try {
            $response = $this->client->request('GET', "{$this->baseUrl}/posts", [
                'query' => ['page' => $page],
                'timeout' => 10,
            ]);
            return $response->toArray();
        } catch (\Throwable $e) {
            $this->logger->error("Ошибка API (список постов): " . $e->getMessage());
            return [];
        }
    }

    public function fetchPostDetail(string $id): ?array
    {
        $attempts = 0;
        while ($attempts < 3) {
            try {
                $response = $this->client->request('GET', "{$this->baseUrl}/post/{$id}", [
                    'timeout' => 10,
                ]);
                return $response->toArray();
            } catch (\Throwable $e) {
                $attempts++;
                sleep(2);
            }
        }
        return null;
    }
}