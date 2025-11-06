<?php

namespace App\MessageHandler;

use App\Entity\Post;
use App\Message\PostMessage;
use App\Service\PostFetcher;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class PostMessageHandler
{
    private array $buffer = [];
    private int $batchSize = 100;

    public function __construct(
        private PostFetcher $fetcher,
        private EntityManagerInterface $em,
        private LoggerInterface $logger
    ) {}

    public function __invoke(PostMessage $message): void
    {
        $detail = $this->fetcher->fetchPostDetail($message->postId);
        if (!$detail) return;

        $post = $this->em->getRepository(Post::class)->find($message->postId) ?? new Post();
        $post->setId($detail['id'] ?? null);
        $post->setTitle($detail['title'] ?? '');
        $post->setDescription($detail['description'] ?? '');
        $post->setBody($detail['body'] ?? '');
        $post->setCreatedAt(new \DateTimeImmutable($detail['createdAt'] ?? 'now'));

        $this->em->persist($post);
        $this->buffer[] = $post;

        if (count($this->buffer) >= $this->batchSize) {
            $this->flushBuffer();
        }
    }

    private function flushBuffer(): void
    {
        $this->em->flush();
        $this->em->clear();
        $this->buffer = [];
        $this->logger->debug("Флаш Doctrine выполнен (очередная партия сохранена)");
    }

    public function __destruct()
    {
        if (!empty($this->buffer)) {
            $this->flushBuffer();
        }
    }
}