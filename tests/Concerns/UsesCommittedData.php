<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\DatabaseTruncation;

/**
 * For tests whose rows must really be committed: other processes have to see
 * them (race conditions) or MySQL has to index them (FULLTEXT search).
 *
 * Laravel truncates before each such test. This also truncates afterwards, so
 * nothing leaks into the transaction-based tests that run later.
 */
trait UsesCommittedData
{
    use DatabaseTruncation;

    protected function setUpUsesCommittedData(): void
    {
        $this->beforeApplicationDestroyed(fn () => $this->truncateTablesForAllConnections());
    }
}
