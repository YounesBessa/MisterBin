<?php

namespace App\Command;

use App\Service\BinImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:update-bins', description: 'Imports the glass bins from the Toulouse Métropole open data')]
class UpdateBinsCommand
{
    public function __construct(private BinImporter $importer)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(sprintf('%d new bin(s) imported.', $this->importer->import()));

        return Command::SUCCESS;
    }
}
