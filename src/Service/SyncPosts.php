<?php

namespace App\Service;

use App\Message\PostMessage;
use Symfony\Component\Messenger\MessageBusInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Stamp\TransportNamesStamp;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Doctrine\ORM\EntityManagerInterface;

class SyncPosts
{
    private int $parallelPages = 10;

    public function __construct(
        private PostFetcher $fetcher,
        private MessageBusInterface $bus,
        private EntityManagerInterface $em,
        private LoggerInterface $logger
    ) {}

    public function syncAllPosts(): void
    {
        $page = 1;

        while (true) {
            $responses = [];
            for ($i = 0; $i < $this->parallelPages; $i++) {
                $responses[$page + $i] = $this->fetcher->fetchPostsPage($page + $i);
            }

            $allEmpty = true;

            foreach ($responses as $pageNum => $posts) {
                if (empty($posts)) continue;

                $allEmpty = false;

                foreach ($posts as $p) {
                    if (empty($p['id'])) continue;

                    if ($this->em->getRepository(\App\Entity\Post::class)->find($p['id'])) {
                        continue; // Уже есть в БД
                    }

                    $this->bus->dispatch(new PostMessage($p['id']));
                }

                $this->logger->info("Страница {$pageNum} обработана: " . count($posts) . " постов");
            }

            if ($allEmpty) {
                $this->logger->info("API закончился — синхронизация завершена");
                break;
            }

            $page += $this->parallelPages;
            sleep(1);
        }
    }

}