<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Unit and Architecture tests run without the framework or a database
| (DESIGN section 9). Feature tests boot Laravel against PostgreSQL.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
