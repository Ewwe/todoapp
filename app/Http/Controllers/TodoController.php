<?php

namespace App\Http\Controllers;

use App\Enums\Priority;
use App\Http\Requests\TodoRequest;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TodoController extends Controller
{
    /**
     * Display the user's todos.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Todo::class);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $priority = Priority::tryFrom((string) $request->string('priority'));
        $status = $request->string('status')->toString();
        $search = trim((string) $request->string('search'));

        $todos = $user->todos()
            ->when($priority, fn ($query) => $query->where('priority', $priority))
            ->when($status === 'completed', fn ($query) => $query->where('completed', true))
            ->when($status === 'incomplete', fn ($query) => $query->where('completed', false))
            ->when($search !== '', function ($query) use ($search) {
                $likeSearch = '%'.addcslashes($search, '\\%_').'%';

                $query->where(
                    fn ($query) => $query
                        ->whereRaw("title LIKE ? ESCAPE '\\'", [$likeSearch])
                        ->orWhereRaw("body LIKE ? ESCAPE '\\'", [$likeSearch]),
                );
            })
            ->orderBy('completed')
            ->orderBy('due_date')
            ->latest('id')
            ->get();

        $today = now()->toDateString();

        $stats = [
            'total' => $user->todos()->count(),
            'active' => $user->todos()->where('completed', false)->count(),
            'completed' => $user->todos()->where('completed', true)->count(),
            'overdue' => $user->todos()
                ->where('completed', false)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', $today)
                ->count(),
        ];

        return Inertia::render('todos/Index', [
            'todos' => $todos,
            'filters' => [
                'priority' => $priority?->value,
                'status' => in_array($status, ['completed', 'incomplete'], true) ? $status : null,
                'search' => $search !== '' ? $search : null,
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * Store a newly created todo.
     */
    public function store(TodoRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $user->todos()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Todo created.')]);

        return to_route('todos.index');
    }

    /**
     * Show the form for editing the todo.
     */
    public function edit(Todo $todo): Response
    {
        Gate::authorize('update', $todo);

        return Inertia::render('todos/Edit', [
            'todo' => $todo,
        ]);
    }

    /**
     * Update the todo.
     */
    public function update(TodoRequest $request, Todo $todo): RedirectResponse
    {
        $todo->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Todo updated.')]);

        return to_route('todos.index');
    }

    /**
     * Delete the todo.
     */
    public function destroy(Todo $todo): RedirectResponse
    {
        Gate::authorize('delete', $todo);

        $todo->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Todo deleted.')]);

        return to_route('todos.index');
    }
}
