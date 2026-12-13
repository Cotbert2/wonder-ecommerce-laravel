<?php

namespace Tests\Unit;

use Tests\TestCase;

class ConfiguracionTest extends TestCase
{
    public function test_dates_use_the_ecuador_timezone(): void
    {
        $this->assertSame('America/Guayaquil', config('app.timezone'));
        $this->assertSame('America/Guayaquil', now()->getTimezone()->getName());
    }
}
