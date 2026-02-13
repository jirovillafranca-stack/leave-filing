<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Leave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveApiTest extends TestCase
{
    use RefreshDatabase; // resets DB between tests

    /** @test */
    public function valid_leave_creation()
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/leaves', [
            'user_id' => $user->id,
            'start_date' => '2026-02-15',
            'end_date' => '2026-02-16',
        ]);

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        $this->assertDatabaseHas('leaves', [
            'user_id' => $user->id,
            'start_date' => '2026-02-15',
            'end_date' => '2026-02-16',
        ]);
    }

    /** @test */
    public function overlapping_leave_is_rejected()
    {
        $user = User::factory()->create();

        // Create existing leave
        Leave::factory()->create([
            'user_id' => $user->id,
            'start_date' => '2026-02-15',
            'end_date' => '2026-02-16',
            'days' => 2,
        ]);

        // Attempt overlapping leave
        $response = $this->postJson('/api/leaves', [
            'user_id' => $user->id,
            'start_date' => '2026-02-16',
            'end_date' => '2026-02-17',
        ]);

        $response->assertStatus(422)
                 ->assertJson(['success' => false]);
    }

    /** @test */
    public function holiday_is_excluded_from_leave_days()
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/leaves', [
            'user_id' => $user->id,
            'start_date' => '2026-02-14', // holiday
            'end_date' => '2026-02-15',
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('leave.days', 1); // holiday excluded
    }
}
