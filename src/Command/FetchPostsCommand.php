<?php

namespace App\Command;

use App\Service\SyncPosts;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:sync-posts',
    description: 'Синхронизирует все посты из API'
)]
class FetchPostsCommand extends Command
{
    public function __construct(private SyncPosts $syncService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->syncService->syncAllPosts();
        $output->writeln('<info>Синхронизация завершена</info>');
        return Command::SUCCESS;
    }
}
