<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAccessDeadlineTest extends TestCase
{
    use RefreshDatabase;

    private function createTask(User $user, array $attributes = []): Task
    {
        return Task::create(array_merge([
            'title' => 'Tugas Pengujian',
            'description' => 'Tugas untuk pengujian akses',
            'due_date' => null,
            'is_completed' => false,
            'priority' => 'medium',
            'user_id' => $user->id,
        ], $attributes));
    }

    public function test_user_only_sees_their_own_tasks(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->createTask($userA, [
            'title' => 'Tugas Milik User A',
        ]);

        $this->createTask($userB, [
            'title' => 'Tugas Milik User B',
        ]);

        $response = $this->actingAs($userA)
            ->get(route('tasks.index'));

        $response->assertOk()
            ->assertSee('Tugas Milik User A')
            ->assertDontSee('Tugas Milik User B');
    }

    public function test_user_cannot_open_another_users_task_edit_page(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $task = $this->createTask($userB);

        $response = $this->actingAs($userA)
            ->get(route('tasks.edit', $task));

        $response->assertForbidden();
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $task = $this->createTask($userB);

        $response = $this->actingAs($userA)
            ->put(route('tasks.update', $task), [
                'title' => 'Judul Diubah',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Tugas Pengujian',
            'user_id' => $userB->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_task(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $task = $this->createTask($userB);

        $response = $this->actingAs($userA)
            ->delete(route('tasks.destroy', $task));

        $response->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $userB->id,
        ]);
    }

    public function test_user_cannot_toggle_another_users_task(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $task = $this->createTask($userB);

        $response = $this->actingAs($userA)
            ->patchJson(route('tasks.toggle', $task));

        $response->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'is_completed' => false,
        ]);
    }

    public function test_task_can_be_created_with_valid_deadline(): void
    {
        $user = User::factory()->create();
        $deadline = now()->addDays(2)->toDateString();

        $response = $this->actingAs($user)
            ->post(route('tasks.store'), [
                'title' => 'Tugas dengan Deadline',
                'due_date' => $deadline,
                'priority' => 'high',
            ]);

        $response->assertRedirect(route('tasks.index'));

        $this->assertTrue(
    Task::where('title', 'Tugas dengan Deadline')
        ->whereDate('due_date', $deadline)
        ->where('user_id', $user->id)
        ->exists()
);
    }

    public function test_task_creation_rejects_invalid_deadline(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('tasks.create'))
            ->post(route('tasks.store'), [
                'title' => 'Tugas dengan Tanggal Salah',
                'due_date' => 'bukan-tanggal',
                'priority' => 'medium',
            ]);

        $response->assertRedirect(route('tasks.create'))
            ->assertSessionHasErrors('due_date');

        $this->assertDatabaseMissing('tasks', [
            'title' => 'Tugas dengan Tanggal Salah',
            'user_id' => $user->id,
        ]);
    }
}
