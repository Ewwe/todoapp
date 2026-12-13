<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TodoController from '@/actions/App/Http/Controllers/TodoController';
import Heading from '@/components/Heading.vue';
import TodoForm, { type TodoItem } from '@/components/TodoForm.vue';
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
    todo: TodoItem;
}>();
</script>

<template>
    <Head :title="`Edit ${todo.title}`" />

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
        <Heading title="Edit todo" :description="todo.title" />

        <section class="max-w-2xl rounded-xl border p-4">
            <TodoForm
                :form="TodoController.update.form(todo.id)"
                :todo="todo"
                submit-label="Save changes"
            />
        </section>
    </div>
</template>
