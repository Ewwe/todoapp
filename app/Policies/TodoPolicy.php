<?php

namespace App\Policies;

use App\Models\Todo;
use App\Models\User;

class TodoPolicy
{
    /**
     * Determine whether the user can view any todos.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the todo.
     */
    public function view(User $user, Todo $todo): bool
    {
        return $todo->user_id === $user->id;
    }

    /**
     * Determine whether the user can create todos.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the todo.
     */
    public function update(User $user, Todo $todo): bool
    {
        return $todo->user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the todo.
     */
    public function delete(User $user, Todo $todo): bool
    {
        return $todo->user_id === $user->id;
    }
}
