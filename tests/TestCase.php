<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\BuildsMarketplace;

abstract class TestCase extends BaseTestCase
{
    use BuildsMarketplace;

    protected function setUp(): void
    {
        parent::setUp();

        // docs/11-TEST-PLAN.md: tests may only ever touch the isolated test database.
        $database = DB::connection()->getDatabaseName();

        if (! str_ends_with((string) $database, '_testing')) {
            throw new RuntimeException("Refusing to run tests against database [{$database}].");
        }

        Storage::fake('public');

        // Pages are rendered without the compiled front-end assets.
        $this->withoutVite();
    }
}
