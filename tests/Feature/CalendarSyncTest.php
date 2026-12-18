<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarSyncTest extends TestCase
{
    use RefreshDatabase;

    private function createTask(User $user, array $attributes = []): Task
    {
        return Task::create(array_merge([
            'title' => 'Tugas Pengujian',
            'description' => 'Tugas untuk pengujian kalender',
            'due_date' => '2026-12-18',
            'is_completed' => false,
            'priority' => 'medium',
            'user_id' => $user->id,
        ], $attributes));
    }

    public function test_calendar_only_displays_tasks_owned_by_user_within_date_range(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $task = $this->createTask($user);

        $this->createTask($user, [
            'title' => 'Tugas tanpa deadline',
            'due_date' => null,
        ]);

        $this->createTask($user, [
            'title' => 'Tugas di luar rentang tanggal',
            'due_date' => '2027-01-05',
        ]);

        $this->createTask($otherUser, [
            'title' => 'Tugas pengguna lain',
        ]);

        $response = $this->actingAs($user)->getJson(route('tasks.calendar', [
            'start' => '2026-12-01T00:00:00',
            'end' => '2027-01-01T00:00:00',
        ]));

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $task->id)
            ->assertJsonPath('0.title', 'Tugas Pengujian')
            ->assertJsonPath('0.start', '2026-12-18')
            ->assertJsonPath('0.backgroundColor', '#f59e0b')
            ->assertJsonPath('0.textColor', '#ffffff')
            ->assertJsonPath('0.url', route('tasks.edit', $task));
    }

    public function test_completed_task_is_displayed_with_gray_color(): void
    {
        $user = User::factory()->create();

        $task = $this->createTask($user, [
            'is_completed' => true,
            'priority' => 'high',
        ]);

        $response = $this->actingAs($user)->getJson(route('tasks.calendar', [
            'start' => '2026-12-01',
            'end' => '2027-01-01',
        ]));

        $response->assertOk()
            ->assertJsonPath('0.id', $task->id)
            ->assertJsonPath('0.backgroundColor', '#6b7280')
            ->assertJsonPath('0.borderColor', '#6b7280')
            ->assertJsonPath('0.classNames', ['fc-event-completed']);
    }

    public function test_guest_cannot_access_calendar_feed(): void
    {
        $response = $this->getJson(route('tasks.calendar'));

        $response->assertUnauthorized();
    }
}
