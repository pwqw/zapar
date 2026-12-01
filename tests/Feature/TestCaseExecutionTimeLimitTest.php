<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TestCaseExecutionTimeLimitTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        set_time_limit(300);
    }

    #[Test]
    public function eachTestStartsWithoutAnExecutionTimeLimit(): void
    {
        $this->assertSame('0', ini_get('max_execution_time'));
    }
}
