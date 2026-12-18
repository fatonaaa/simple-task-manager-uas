<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Services\RecurrenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecurringTaskTest extends TestCase
{
    use RefreshDatabase;

    private function createTask(User $user, array $attributes = []): Task
    {
        return Task::create(array_merge([
            'title' => 'Tugas Berulang',
            'description' => 'Pengujian tugas berulang',
            'due_date' => '2026-12-18',
            'is_completed' => false,
            'priority' => 'medium',
            'user_id' => $user->id,
        ], $attributes));
    }

    public function test_recurrence_presets_are_converted_to_rrule(): void
    {
        $service = app(RecurrenceService::class);
        $date = Carbon::parse('2026-12-18');

        $this->assertSame(
            'FREQ=DAILY',
            $service->presetToRrule('daily', $date)
        );

        $this->assertSame(
            'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR',
            $service->presetToRrule('weekdays', $date)
        );

        $this->assertSame(
            'FREQ=WEEKLY;BYDAY=FR',
            $service->presetToRrule('weekly', $date)
        );

        $this->assertSame(
            'FREQ=MONTHLY;BYMONTHDAY=18',
            $service->presetToRrule('monthly', $date)
        );

        $this->assertNull(
            $service->presetToRrule('unknown', $date)
        );
    }

    public function test_next_occurrence_is_generated_for_each_recurrence_type(): void
    {
        $user = User::factory()->create();
        $service = app(RecurrenceService::class);

        $cases = [
            'daily' => [
                'rule' => 'FREQ=DAILY',
                'expected' => '2026-12-19',
            ],
            'weekdays' => [
                'rule' => 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR',
                'expected' => '2026-12-21',
            ],
            'weekly' => [
                'rule' => 'FREQ=WEEKLY;BYDAY=FR',
                'expected' => '2026-12-25',
            ],
            'monthly' => [
                'rule' => 'FREQ=MONTHLY;BYMONTHDAY=18',
                'expected' => '2027-01-18',
            ],
        ];

        foreach ($cases as $type => $case) {
            $task = $this->createTask($user, [
                'title' => 'Tugas ' . $type,
                'recurrence_rule' => $case['rule'],
            ]);

            $nextTask = $service->spawnNextOccurrence(
                $task,
                Carbon::parse('2026-12-18')
            );

            $this->assertInstanceOf(
                Task::class,
                $nextTask,
                "Tugas {$type} seharusnya menghasilkan tugas berikutnya."
            );

            $this->assertSame(
                $case['expected'],
                $nextTask->due_date->toDateString()
            );
        }
    }

    public function test_next_occurrence_is_not_created_twice(): void
    {
        $user = User::factory()->create();

        $task = $this->createTask($user, [
            'recurrence_rule' => 'FREQ=DAILY',
        ]);

        $service = app(RecurrenceService::class);
        $afterDate = Carbon::parse('2026-12-18');

        $first = $service->spawnNextOccurrence($task, $afterDate);
        $second = $service->spawnNextOccurrence($task, $afterDate);

        $this->assertInstanceOf(Task::class, $first);
        $this->assertNull($second);

        $this->assertDatabaseCount('tasks', 2);
    }

    public function test_task_without_recurrence_does_not_generate_next_occurrence(): void
    {
        $user = User::factory()->create();

        $task = $this->createTask($user);

        $service = app(RecurrenceService::class);

        $nextTask = $service->spawnNextOccurrence(
            $task,
            Carbon::parse('2026-12-18')
        );

        $this->assertNull($nextTask);
        $this->assertDatabaseCount('tasks', 1);
    }

    public function test_completing_recurring_task_generates_next_task(): void
    {
        $user = User::factory()->create();

        $task = $this->createTask($user, [
            'recurrence_rule' => 'FREQ=DAILY',
        ]);

        $response = $this->actingAs($user)->patchJson(
            route('tasks.toggle', $task)
        );

        $response->assertOk()
            ->assertJsonPath('is_completed', true);

        $this->assertTrue(
            Task::where('recurrence_parent_id', $task->id)
                ->whereDate('due_date', '2026-12-19')
                ->where('is_completed', false)
                ->where('title', 'Tugas Berulang')
                ->exists()
        );
    }

    public function test_completing_recurring_child_generates_following_task(): void
    {
        $user = User::factory()->create();

        $rootTask = $this->createTask($user, [
            'recurrence_rule' => 'FREQ=DAILY',
        ]);

        $childTask = $this->createTask($user, [
            'due_date' => '2026-12-19',
            'recurrence_parent_id' => $rootTask->id,
        ]);

        $response = $this->actingAs($user)->patchJson(
            route('tasks.toggle', $childTask)
        );

        $response->assertOk()
            ->assertJsonPath('is_completed', true);

        $this->assertTrue(
            Task::where('recurrence_parent_id', $rootTask->id)
                ->whereDate('due_date', '2026-12-20')
                ->where('is_completed', false)
                ->exists()
        );
    }

    public function test_completing_non_recurring_task_does_not_generate_another_task(): void
    {
        $user = User::factory()->create();

        $task = $this->createTask($user);

        $response = $this->actingAs($user)->patchJson(
            route('tasks.toggle', $task)
        );

        $response->assertOk()
            ->assertJsonPath('is_completed', true);

        $this->assertDatabaseCount('tasks', 1);
    }
}
