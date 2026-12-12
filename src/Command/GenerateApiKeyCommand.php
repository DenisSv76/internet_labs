<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:api-key:generate',
    description: 'Сгенерировать админский API-ключ и его SHA-256 хеш',
)]
class GenerateApiKeyCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $key = 'ak_'.bin2hex(random_bytes(32));
        $hash = hash('sha256', $key);

        $output->writeln('<info>API-ключ (показывается один раз):</info>');
        $output->writeln($key);
        $output->writeln('');
        $output->writeln('<info>Добавь в .env.local:</info>');
        $output->writeln('ADMIN_API_KEY_HASH='.$hash);

        return Command::SUCCESS;
    }
}
