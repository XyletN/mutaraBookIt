<?php

namespace Tests\Feature;

use App\Models\IotDevice;
use App\Models\Room;
use App\Services\RoomStatusService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IotApiTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private IotDevice $device;

    private string $token = 'test-device-token-0123456789';

    protected function setUp(): void
    {
        parent::setUp();

        config(['mutarobookit.iot.enabled' => true]);

        $this->room = Room::factory()->create();
        $this->device = IotDevice::factory()->create([
            'room_id' => $this->room->id,
            'device_uid' => 'esp32-test-device',
            'token_hash' => Hash::make($this->token),
            'token_last_four' => '6789',
            'status' => 'offline',
        ]);
    }

    public function test_device_can_report_occupancy(): void
    {
        $this->withHeaders($this->deviceHeaders())
            ->postJson('/api/iot/occupancy', ['occupied' => true, 'firmware' => '2.1.0'])
            ->assertOk()
            ->assertJsonPath('occupied', true)
            ->assertJsonPath('room_id', $this->room->id);

        $this->room->refresh();
        $this->device->refresh();

        $this->assertTrue($this->room->iot_occupied);
        $this->assertNotNull($this->room->iot_last_seen_at);
        $this->assertSame('online', $this->device->status);
        $this->assertSame('2.1.0', $this->device->firmware_version);
        $this->assertDatabaseHas('iot_logs', [
            'iot_device_id' => $this->device->id,
            'type' => 'occupancy',
            'occupied' => true,
        ]);
    }

    public function test_device_can_send_a_heartbeat(): void
    {
        $this->withHeaders($this->deviceHeaders())
            ->postJson('/api/iot/heartbeat', ['firmware' => '2.1.0', 'uptime_seconds' => 3600])
            ->assertOk()
            ->assertJsonStructure(['message', 'log_id', 'server_time']);

        $this->assertSame('online', $this->device->refresh()->status);
        $this->assertDatabaseHas('iot_logs', [
            'iot_device_id' => $this->device->id,
            'type' => 'heartbeat',
        ]);
    }

    public function test_device_identity_endpoint_returns_device_details(): void
    {
        $this->withHeaders($this->deviceHeaders())
            ->getJson('/api/iot/me')
            ->assertOk()
            ->assertJsonPath('device_uid', 'esp32-test-device')
            ->assertJsonPath('room.id', $this->room->id);
    }

    public function test_requests_without_credentials_are_rejected(): void
    {
        $this->postJson('/api/iot/occupancy', ['occupied' => true])
            ->assertUnauthorized();
    }

    public function test_requests_with_an_invalid_token_are_rejected(): void
    {
        $this->withHeaders([
            'Authorization' => 'Bearer wrong-token',
            'X-Device-UID' => 'esp32-test-device',
        ])
            ->postJson('/api/iot/occupancy', ['occupied' => true])
            ->assertUnauthorized();
    }

    public function test_occupancy_requires_a_boolean_payload(): void
    {
        $this->withHeaders($this->deviceHeaders())
            ->postJson('/api/iot/occupancy', ['occupied' => 'maybe'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('occupied');
    }

    public function test_occupancy_is_unavailable_when_iot_is_disabled(): void
    {
        config(['mutarobookit.iot.enabled' => false]);

        $this->withHeaders($this->deviceHeaders())
            ->postJson('/api/iot/occupancy', ['occupied' => true])
            ->assertStatus(503);
    }

    public function test_reported_occupancy_changes_the_room_status(): void
    {
        $this->travelTo(Carbon::parse('2026-06-02 10:00:00'));

        $this->withHeaders($this->deviceHeaders())
            ->postJson('/api/iot/occupancy', ['occupied' => true])
            ->assertOk();

        $this->assertSame('in_use', app(RoomStatusService::class)->status($this->room->refresh())->value);
    }

    /**
     * @return array<string, string>
     */
    private function deviceHeaders(): array
    {
        return [
            'Authorization' => 'Bearer '.$this->token,
            'X-Device-UID' => $this->device->device_uid,
        ];
    }
}
