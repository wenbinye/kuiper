<?php

namespace kuiper\demo;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'foo')]
class FooCommand extends Command
{
    public function __invoke(OutputInterface $output): int
    {
        $output->writeln("hello world");
        return Command::SUCCESS;
    }
}