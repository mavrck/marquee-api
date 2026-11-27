<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Device;
use App\Models\Screen;
use App\Services\DeviceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DeviceServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_adds_a_device_to_the_screen(): void
    {
        $screen = Screen::factory()->create();

        $device = (new DeviceService)->register($screen, 'Office wall');

        $this->assertTrue($device->screen->is($screen));
    }

    public function test_issue_token_leaves_the_device_with_exactly_one_token(): void
    {
        $device = Device::factory()->create();
        $service = new DeviceService;

        $first = $service->issueToken($device);
        $second = $service->issueToken($device);

        $this->assertNotSame($first, $second);
        $this->assertSame(1, $device->tokens()->count());
        $this->assertSame(DeviceService::TOKEN_NAME, $device->tokens()->first()?->name);
    }

    public function test_revoking_one_devices_token_leaves_the_screens_other_devices_working(): void
    {
        $screen = Screen::factory()->create();
        [$wall, $desk] = Device::factory()->for($screen)->count(2)->create()->all();
        $service = new DeviceService;
        $service->issueToken($wall);
        $service->issueToken($desk);

        $service->issueToken($wall);

        $this->assertSame(1, $desk->tokens()->count());
        $this->assertSame(2, $screen->devices()->withCount('tokens')->get()->sum('tokens_count'));
    }
}
