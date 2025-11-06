<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class PostFetcher
{
    private string $baseUrl = 'https://proof.moneymediagroup.co.uk/api';
    private int $batchSize = 10;

    public function __construct(
        private HttpClientInterface $client,
        private LoggerInterface $logger
    ) {}

    public function fetchPostsPage(int $page): array
    {
        try {
            $response = $this->client->request('GET', "{$this->baseUrl}/posts", [
                'query' => ['page' => $page],
                'timeout' => 30,
            ]);

            if ($response->getStatusCode() === 429) {
                $this->logger->warning("API вернуло 429 на странице {$page}, ждём 5 сек.");
                sleep(5);
                return $this->fetchPostsPage($page);
            }

            if ($response->getStatusCode() !== 200) {
                $this->logger->error("Ошибка {$response->getStatusCode()} при запросе страницы {$page}");
                return [];
            }

            return $response->toArray();
        } catch (ExceptionInterface $e) {
            $this->logger->error("Ошибка сети при запросе страницы {$page}: {$e->getMessage()}");
            return [];
        }
    }

    public function fetchPostDetailsBatch(array $ids): array
    {
        $results = [];
        $chunks = array_chunk($ids, $this->batchSize);

        foreach ($chunks as $chunkIndex => $chunk) {
            $responses = [];

            foreach ($chunk as $id) {
                $responses[$id] = $this->client->request('GET', "{$this->baseUrl}/post/{$id}", [
                    'timeout' => 60,
                ]);
            }

            foreach ($this->client->stream($responses, 60) as $response => $chunkData) {
                /** @var ResponseInterface $response */
                if ($chunkData->isLast()) {
                    $id = array_search($response, $responses, true);
                    try {
                        $results[$id] = $response->toArray();
                    } catch (ExceptionInterface $e) {
                        $this->logger->warning("Ошибка при обработке поста {$id}: " . $e->getMessage());
                    }
                }
            }

            $this->logger->info("Обработан батч #" . ($chunkIndex + 1) . " (" . count($chunk) . " постов)");

            sleep(1);
        }

        return $results;
    }

    public function fetchPostDetail(string $id): ?array
    {
        try {
            $response = $this->client->request('GET', "{$this->baseUrl}/post/{$id}", ['timeout' => 30]);

            if ($response->getStatusCode() === 429) {
                $this->logger->warning("429 для поста {$id}, ждём 2 сек и повторяем");
                sleep(2);
                return $this->fetchPostDetail($id);
            }

            if ($response->getStatusCode() !== 200) {
                $this->logger->warning("Ошибка {$response->getStatusCode()} при получении поста {$id}");
                return null;
            }

            return $response->toArray();
        } catch (ExceptionInterface $e) {
            $this->logger->warning("Ошибка сети для поста {$id}: " . $e->getMessage());
            return null;
        }
    }
}