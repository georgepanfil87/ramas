<?php

use Tests\TestCase;

/*
| Feature tests run against Postgres (CLAUDE.md §5). RefreshDatabase is enabled
| once the first migrations and the local Postgres (M1 step 2) exist.
*/
pest()->extend(TestCase::class)->in('Feature');
