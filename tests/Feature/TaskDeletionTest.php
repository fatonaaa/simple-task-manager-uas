<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\Subtask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_delete_task_with_its_subtasks(): void
    {
        $user = User::factory()->create();

        $task = Task::create([
            'title' => 'Main Task',
            'user_id' => $user->id,
        ]);

        $subtask1 = Subtask::create([
            'task_id' => $task->id,
            'title' => 'Subtask 1',
        ]);

        $subtask2 = Subtask::create([
            'task_id' => $task->id,
            'title' => 'Subtask 2',
        ]);

        $response = $this
            ->actingAs($user)
            ->delete(route('tasks.destroy', $task));

        $response->assertRedirect(route('tasks.index'));

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);

        $this->assertDatabaseMissing('subtasks', [
            'id' => $subtask1->id,
        ]);

        $this->assertDatabaseMissing('subtasks', [
            'id' => $subtask2->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_task_with_subtasks(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $task = Task::create([
            'title' => 'Other User Task',
            'user_id' => $owner->id,
        ]);

        $subtask = Subtask::create([
            'task_id' => $task->id,
            'title' => 'Other User Subtask',
        ]);

        $response = $this
            ->actingAs($otherUser)
            ->delete(route('tasks.destroy', $task));

        $response->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
        ]);

        $this->assertDatabaseHas('subtasks', [
            'id' => $subtask->id,
        ]);
    }
}
