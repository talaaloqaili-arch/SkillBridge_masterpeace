<?php

namespace Tests\Feature;

use App\Models\Exchange;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExchangePagesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeding_populates_at_least_ten_requests_and_active_exchanges_for_a_student(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $maya = User::query()->where('email', 'maya@skillbridge.test')->firstOrFail();

        $this->assertGreaterThanOrEqual(
            10,
            $maya->receivedExchanges()->where('status', Exchange::PENDING)->count(),
        );
        $this->assertGreaterThanOrEqual(
            10,
            $maya->sentExchanges()->where('status', Exchange::PENDING)->count(),
        );
        $this->assertGreaterThanOrEqual(
            10,
            $maya->exchanges()->where('status', Exchange::ACTIVE)->count(),
        );

        $this->actingAs($maya)
            ->get(route('exchanges.requests'))
            ->assertOk()
            ->assertSee('Received (')
            ->assertSee('Sent (');

        $this->actingAs($maya)
            ->get(route('exchanges.active'))
            ->assertOk()
            ->assertSee('In progress (');
    }
}
