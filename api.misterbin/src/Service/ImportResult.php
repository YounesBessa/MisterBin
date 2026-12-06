<?php

namespace App\Service;

/**
 * Outcome of one open-data import (see BinImporter).
 */
final readonly class ImportResult
{
    public function __construct(
        public int $created,
        public int $updated,
        public int $removed,
        public int $inFeed,
    ) {
    }

    public function summary(): string
    {
        return sprintf(
            '%d benne(s) dans le flux : %d ajoutée(s), %d mise(s) à jour, %d supprimée(s).',
            $this->inFeed,
            $this->created,
            $this->updated,
            $this->removed,
        );
    }
}
