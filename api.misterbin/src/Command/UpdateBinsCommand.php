<?php

namespace App\Command;

use App\Service\BinImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:update-bins', description: 'Synchronises the glass bins with the open data (BINS_SOURCE_URL)')]
class UpdateBinsCommand
{
    public function __construct(private BinImporter $importer)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'URL or JSON file to import from instead of BINS_SOURCE_URL (e.g. data/toulouse-verre.json)')] ?string $source = null,
    ): int {
        try {
            $result = $this->importer->import($source);
        } catch (\Throwable $e) {
            $io->error('Import failed: '.$e->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf(
            '%d bin(s) in the feed: %d created, %d updated, %d removed.',
            $result->inFeed,
            $result->created,
            $result->updated,
            $result->removed,
        ));

        return Command::SUCCESS;
    }
}
