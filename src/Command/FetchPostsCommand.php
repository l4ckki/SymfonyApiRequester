<?php

namespace App\Command;

use App\Service\SyncPosts;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:sync-posts',
    description: 'Синхронизирует все посты из API'
)]
class FetchPostsCommand extends Command
{
    public function __construct(
        private SyncPosts $syncService,
        private LoggerInterface $logger
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('async', null, InputOption::VALUE_NONE, 'Отправлять посты в асинхронную очередь')
            ->addOption('sync', null, InputOption::VALUE_NONE, 'Обрабатывать посты синхронно (по умолчанию)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $async = $input->getOption('async');
        $sync = $input->getOption('sync');

        $processingMode = ($async && !$sync) ? true : false;

        if ($processingMode) {
            $io->note([
                'Режим: асинхронная обработка',
                'Сообщения будут отправлены в очередь',
                'Для обработки запустите: php bin/console messenger:consume async -vv'
            ]);
        } else {
            $io->note('Режим: синхронная обработка');
        }

        try 
        {
            $this->syncService->syncAllPosts($processingMode);
            
            if ($processingMode) {
                $io->success('Синхронизация завершена. Сообщения отправлены в очередь.');
                $io->text('Запустите воркер для обработки: php bin/console messenger:consume async -vv');
            } 
            else 
            {
                $io->success('Синхронизация и обработка завершены. Все посты сохранены в БД.');
            }
            
            return Command::SUCCESS;
            
        } 
        catch (\Exception $e) 
        {
            $this->logger->error('Ошибка при синхронизации: ' . $e->getMessage());
            $io->error('Произошла ошибка: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}