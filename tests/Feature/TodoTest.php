<?php

namespace Tests\Feature;

use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TodoTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get(route('todos.index'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_are_redirected_to_verification(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('todos.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_users_only_see_their_own_todos(): void
    {
        $user = User::factory()->create();
        $todo = Todo::factory()->for($user)->create(['title' => 'My task']);
        Todo::factory()->create(['title' => 'Someone else']);

        $this->actingAs($user)
            ->get(route('todos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('todos/Index')
                ->has('todos', 1)
                ->where('todos.0.id', $todo->id)
                ->where('todos.0.title', 'My task'),
            );
    }

    public function test_index_includes_todo_stats(): void
    {
        $user = User::factory()->create();
        Todo::factory()->for($user)->create(['completed' => false, 'due_date' => null]);
        Todo::factory()->for($user)->create(['completed' => false, 'due_date' => now()->subDay()]);
        Todo::factory()->for($user)->create(['completed' => false, 'due_date' => now()->addDay()]);
        Todo::factory()->for($user)->create(['completed' => true, 'due_date' => now()->subDay()]);
        Todo::factory()->create(['completed' => false, 'due_date' => now()->subDay()]);

        $this->actingAs($user)
            ->get(route('todos.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.total', 4)
                ->where('stats.active', 3)
                ->where('stats.completed', 1)
                ->where('stats.overdue', 1),
            );
    }

    public function test_users_can_filter_todos_by_priority(): void
    {
        $user = User::factory()->create();
        $high = Todo::factory()->for($user)->create(['priority' => 'high']);
        Todo::factory()->for($user)->create(['priority' => 'low']);

        $this->actingAs($user)
            ->get(route('todos.index', ['priority' => 'high']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('todos', 1)
                ->where('todos.0.id', $high->id),
            );
    }

    public function test_users_can_filter_todos_by_status(): void
    {
        $user = User::factory()->create();
        $completed = Todo::factory()->for($user)->create(['completed' => true]);
        Todo::factory()->for($user)->create(['completed' => false]);

        $this->actingAs($user)
            ->get(route('todos.index', ['status' => 'completed']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('todos', 1)
                ->where('todos.0.id', $completed->id),
            );
    }

    public function test_users_can_search_todos_by_title_or_body(): void
    {
        $user = User::factory()->create();
        $titleMatch = Todo::factory()->for($user)->create(['title' => 'Buy groceries', 'body' => 'Nothing special', 'due_date' => null]);
        $bodyMatch = Todo::factory()->for($user)->create(['title' => 'Unrelated', 'body' => 'Remember groceries list', 'due_date' => null]);
        Todo::factory()->for($user)->create(['title' => 'Other', 'body' => 'Other', 'due_date' => null]);

        $this->actingAs($user)
            ->get(route('todos.index', ['search' => 'groceries']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('todos', 2)
                ->where('todos.0.id', $bodyMatch->id)
                ->where('todos.1.id', $titleMatch->id),
            );
    }

    public function test_search_treats_percent_and_underscore_as_literal_characters(): void
    {
        $user = User::factory()->create();
        $literalMatch = Todo::factory()->for($user)->create(['title' => '50% off_sale', 'body' => null, 'due_date' => null]);
        Todo::factory()->for($user)->create(['title' => 'Unrelated todo', 'body' => null, 'due_date' => null]);

        $this->actingAs($user)
            ->get(route('todos.index', ['search' => '%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('todos', 1)
                ->where('todos.0.id', $literalMatch->id),
            );

        $this->actingAs($user)
            ->get(route('todos.index', ['search' => '_sale']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('todos', 1)
                ->where('todos.0.id', $literalMatch->id),
            );
    }

    public function test_users_can_create_a_todo(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('todos.store'), $this->payload())
            ->assertRedirect(route('todos.index'));

        $this->assertDatabaseHas('todos', [
            'user_id' => $user->id,
            'title' => 'Buy milk',
            'body' => 'Two liters',
            'priority' => 'high',
            'due_date' => '2026-12-20',
            'completed' => false,
        ]);
    }

    public function test_title_and_priority_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('todos.index'))
            ->post(route('todos.store'), [
                'title' => '',
                'priority' => 'urgent',
            ])
            ->assertRedirect(route('todos.index'))
            ->assertSessionHasErrors(['title', 'priority']);
    }

    public function test_users_can_update_their_todo(): void
    {
        $user = User::factory()->create();
        $todo = Todo::factory()->for($user)->create();

        $this->actingAs($user)
            ->put(route('todos.update', $todo), $this->payload([
                'title' => 'Updated title',
                'completed' => true,
            ]))
            ->assertRedirect(route('todos.index'));

        $this->assertDatabaseHas('todos', [
            'id' => $todo->id,
            'title' => 'Updated title',
            'completed' => true,
        ]);
    }

    public function test_users_cannot_update_a_todo_they_do_not_own(): void
    {
        $todo = Todo::factory()->create(['title' => 'Original']);

        $this->actingAs(User::factory()->create())
            ->put(route('todos.update', $todo), $this->payload([
                'title' => 'Hijacked',
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('todos', [
            'id' => $todo->id,
            'title' => 'Original',
        ]);
    }

    public function test_users_can_delete_their_todo(): void
    {
        $user = User::factory()->create();
        $todo = Todo::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete(route('todos.destroy', $todo))
            ->assertRedirect(route('todos.index'));

        $this->assertDatabaseMissing('todos', ['id' => $todo->id]);
    }

    public function test_users_cannot_delete_a_todo_they_do_not_own(): void
    {
        $todo = Todo::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('todos.destroy', $todo))
            ->assertForbidden();

        $this->assertDatabaseHas('todos', ['id' => $todo->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Buy milk',
            'body' => 'Two liters',
            'priority' => 'high',
            'due_date' => '2026-12-20',
            'completed' => false,
        ], $overrides);
    }
}
