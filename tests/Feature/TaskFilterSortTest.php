<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskFilterSortTest extends TestCase
{
    use RefreshDatabase;

    private function createCategory(User $user, string $name): Category
    {
        return Category::create([
            'user_id' => $user->id,
            'name' => $name,
            'color' => '#8b5cf6',
        ]);
    }

    private function createTask(
        User $user,
        string $title,
        string $priority = 'medium'
    ): Task {
        return $user->tasks()->create([
            'title' => $title,
            'description' => 'Tugas untuk pengujian',
            'priority' => $priority,
            'is_completed' => false,
        ]);
    }

    public function test_tasks_can_be_filtered_by_category(): void
    {
        $user = User::factory()->create();

        $categoryKuliah = $this->createCategory($user, 'Kuliah');
        $categoryPribadi = $this->createCategory($user, 'Pribadi');

        $taskKuliah = $this->createTask(
            $user,
            'Mengerjakan tugas kuliah'
        );

        $taskPribadi = $this->createTask(
            $user,
            'Membeli kebutuhan pribadi'
        );

        $taskKuliah->categories()->attach($categoryKuliah->id);
        $taskPribadi->categories()->attach($categoryPribadi->id);

        $response = $this->actingAs($user)->get(
            route('tasks.index', [
                'category' => $categoryKuliah->id,
            ])
        );

        $response->assertOk()
            ->assertViewHas('tasks', function ($tasks) use ($taskKuliah, $taskPribadi) {
                $taskIds = $tasks->getCollection()
                    ->pluck('id')
                    ->all();

                return $taskIds === [$taskKuliah->id]
                    && !in_array($taskPribadi->id, $taskIds);
            });
    }

    public function test_tasks_can_be_sorted_by_priority(): void
    {
        $user = User::factory()->create();

        $taskLow = $this->createTask(
            $user,
            'Tugas prioritas rendah',
            'low'
        );

        $taskHigh = $this->createTask(
            $user,
            'Tugas prioritas tinggi',
            'high'
        );

        $taskMedium = $this->createTask(
            $user,
            'Tugas prioritas sedang',
            'medium'
        );

        $response = $this->actingAs($user)->get(
            route('tasks.index', ['sort' => 'priority'])
        );

        $response->assertOk()
            ->assertViewHas('tasks', function ($tasks) use (
                $taskHigh,
                $taskMedium,
                $taskLow
            ) {
                $taskIds = $tasks->getCollection()
                    ->pluck('id')
                    ->all();

                return $taskIds === [
                    $taskHigh->id,
                    $taskMedium->id,
                    $taskLow->id,
                ];
            });
    }

    public function test_category_filter_can_be_combined_with_priority_sort(): void
    {
        $user = User::factory()->create();

        $categoryKuliah = $this->createCategory($user, 'Kuliah');
        $categoryPribadi = $this->createCategory($user, 'Pribadi');

        $taskHigh = $this->createTask(
            $user,
            'Tugas kuliah prioritas tinggi',
            'high'
        );

        $taskLow = $this->createTask(
            $user,
            'Tugas kuliah prioritas rendah',
            'low'
        );

        $taskOther = $this->createTask(
            $user,
            'Tugas pribadi prioritas tinggi',
            'high'
        );

        $taskHigh->categories()->attach($categoryKuliah->id);
        $taskLow->categories()->attach($categoryKuliah->id);
        $taskOther->categories()->attach($categoryPribadi->id);

        $response = $this->actingAs($user)->get(
            route('tasks.index', [
                'category' => $categoryKuliah->id,
                'sort' => 'priority',
            ])
        );

        $response->assertOk()
            ->assertViewHas('tasks', function ($tasks) use (
                $taskHigh,
                $taskLow,
                $taskOther
            ) {
                $taskIds = $tasks->getCollection()
                    ->pluck('id')
                    ->all();

                return $taskIds === [
                    $taskHigh->id,
                    $taskLow->id,
                ] && !in_array($taskOther->id, $taskIds);
            });
    }
}