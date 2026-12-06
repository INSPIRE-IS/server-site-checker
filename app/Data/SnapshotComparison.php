<?php

namespace App\Data;

final readonly class SnapshotComparison
{
    /**
     * @param  array{before: string|null, after: string|null, changed: bool}  $phpVersion
     * @param  array{added: list<string>, removed: list<string>}  $extensions
     * @param  list<array<string, mixed>>  $passToFail
     * @param  list<array<string, mixed>>  $composerChanges
     * @param  list<array<string, mixed>>  $httpStatusChanges
     * @param  list<array<string, mixed>>  $responseRegressions
     * @param  list<array<string, mixed>>  $missingQueueWorkers
     * @param  list<array<string, mixed>>  $newPendingMigrations
     */
    public function __construct(
        public int $beforeRunId,
        public int $afterRunId,
        public array $phpVersion,
        public array $extensions,
        public array $passToFail,
        public array $composerChanges,
        public array $httpStatusChanges,
        public array $responseRegressions,
        public array $missingQueueWorkers,
        public array $newPendingMigrations,
        public string $plainText,
        public string $markdown,
    ) {}

    public function changeCount(): int
    {
        return ($this->phpVersion['changed'] ? 1 : 0)
            + count($this->extensions['added'])
            + count($this->extensions['removed'])
            + count($this->passToFail)
            + count($this->composerChanges)
            + count($this->httpStatusChanges)
            + count($this->responseRegressions)
            + count($this->missingQueueWorkers)
            + count($this->newPendingMigrations);
    }
}
