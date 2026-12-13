<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import TodoController from '@/actions/App/Http/Controllers/TodoController';
import Heading from '@/components/Heading.vue';
import TodoForm, { type TodoItem } from '@/components/TodoForm.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index as todosIndex } from '@/routes/todos';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Todos',
                href: todosIndex(),
            },
        ],
    },
});

defineProps<{
    todos: TodoItem[];
}>();

const priorityVariant = (priority: TodoItem['priority']) => {
    if (priority === 'high') {
        return 'destructive';
    }

    if (priority === 'low') {
        return 'secondary';
    }

    return 'default';
};
</script>

<template>
    <Head title="Todos" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
        <Heading
            title="Todos"
            description="Tasks that belong to your account."
        />

        <section class="rounded-xl border p-4">
            <h2 class="mb-4 text-base font-medium">New todo</h2>
            <TodoForm
                :form="TodoController.store.form()"
                submit-label="Add todo"
                reset-on-success
            />
        </section>

        <section class="space-y-3">
            <p v-if="todos.length === 0" class="text-sm text-muted-foreground">
                No todos yet.
            </p>

            <article
                v-for="todo in todos"
                :key="todo.id"
                class="flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-start sm:justify-between"
                :class="todo.completed ? 'opacity-70' : ''"
            >
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3
                            class="font-medium"
                            :class="todo.completed ? 'line-through' : ''"
                        >
                            {{ todo.title }}
                        </h3>
                        <Badge :variant="priorityVariant(todo.priority)">
                            {{ todo.priority }}
                        </Badge>
                        <span
                            v-if="todo.due_date"
                            class="text-xs text-muted-foreground"
                        >
                            Due {{ todo.due_date }}
                        </span>
                    </div>
                    <p
                        v-if="todo.body"
                        class="text-sm whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ todo.body }}
                    </p>
                </div>

                <div class="flex shrink-0 gap-2">
                    <Button variant="outline" size="sm" as-child>
                        <Link
                            :href="TodoController.edit(todo.id)"
                            :data-test="`todo-edit-${todo.id}`"
                        >
                            Edit
                        </Link>
                    </Button>
                    <Form
                        v-bind="TodoController.destroy.form(todo.id)"
                    >
                        <Button
                            type="submit"
                            variant="destructive"
                            size="sm"
                            :data-test="`todo-delete-${todo.id}`"
                        >
                            Delete
                        </Button>
                    </Form>
                </div>
            </article>
        </section>
    </div>
</template>
