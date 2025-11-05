<?php

namespace App\Service;

use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class SyncPosts
{
    public function __construct(
        private PostFetcher $apiClient,
        private EntityManagerInterface $em,
        private LoggerInterface $logger
    ) {}

    public function syncAllPosts(): void
    {
        $page = 1;
        $requests = 0;

        while ($page < 10) {
            $posts = $this->apiClient->fetchPosts($page);

            if (empty($posts['data'] ?? $posts)) break;
            $postsList = $posts['data'] ?? $posts;

            foreach ($postsList as $p) {
                if ($requests >= 100) {
                    sleep(60);
                    $requests = 0;
                }

                $detail = $this->apiClient->fetchPostDetail($p['id']);
                $requests++;

                if (!$detail) continue;

                $post = $this->em->getRepository(Post::class)->findOneBy(['id' => $p['id']]) ?? new Post();
                $post->setId($p['id']);
                $post->setTitle($p['title'] ?? '');
                $post->setDescription($p['description'] ?? '');
                $post->setBody($detail['body'] ?? null);
                $post->setCreatedAt(new \DateTimeImmutable($p['created_at'] ?? 'now'));

                $this->em->persist($post);
            }

            echo $post->getId();
            $this->em->flush();
            $page++;
        }

        $this->logger->info("Все посты синхронизированы");
    }
}
