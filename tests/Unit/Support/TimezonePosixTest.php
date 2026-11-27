<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\TimezonePosix;
use Tests\TestCase;

final class TimezonePosixTest extends TestCase
{
    public function test_it_reads_posix_strings_from_zoneinfo(): void
    {
        $posix = new TimezonePosix;

        $this->assertSame('EST5EDT,M3.2.0,M11.1.0', $posix->for('America/New_York'));
        $this->assertSame('MST7', $posix->for('America/Phoenix'));
        $this->assertSame('IST-5:30', $posix->for('Asia/Kolkata'));
    }

    public function test_anything_but_a_real_zone_name_is_null(): void
    {
        $posix = new TimezonePosix;

        $this->assertNull($posix->for('Mars/Olympus'));
        $this->assertNull($posix->for('../../etc/passwd'));
    }
}
