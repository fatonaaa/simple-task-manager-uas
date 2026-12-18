<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_mark_task_as_completed(): void
    {
        $user = User::factory()->create();

        $task = Task::create([
            'title' => 'Test Task',
            'user_id' => $user->id,
            'is_completed' => false,
        ]);

        $this->actingAs($user)
            ->patchJson(route('tasks.toggle', $task))
            ->assertOk()
            ->assertJson(['is_completed' => true]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'is_completed' => true,
        ]);
    }

    public function test_user_can_mark_completed_task_as_incomplete(): void
    {
        $user = User::factory()->create();

        $task = Task::create([
            'title' => 'Completed Task',
            'user_id' => $user->id,
            'is_completed' => true,
        ]);

        $this->actingAs($user)
            ->patchJson(route('tasks.toggle', $task))
            ->assertOk()
            ->assertJson(['is_completed' => false]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'is_completed' => false,
        ]);
    }

    public function test_user_cannot_change_another_users_task_status(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $task = Task::create([
            'title' => 'Another User Task',
            'user_id' => $owner->id,
            'is_completed' => false,
        ]);

        $this->actingAs($otherUser)
            ->patchJson(route('tasks.toggle', $task))
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'is_completed' => false,
        ]);
    }
}