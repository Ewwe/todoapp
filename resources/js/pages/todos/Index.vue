<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import TodoController from '@/actions/App/Http/Controllers/TodoController';
import Heading from '@/components/Heading.vue';
import TodoForm, {
    type TodoItem,
    type TodoPriority,
} from '@/components/TodoForm.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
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

type TodoStatus = 'completed' | 'incomplete';

const props = defineProps<{
    todos: TodoItem[];
    filters: {
        priority: TodoPriority | null;
        status: TodoStatus | null;
        search: string | null;
    };
}>();

const priorityOptions: { value: TodoPriority; label: string }[] = [
    { value: 'low', label: 'Low' },
    { value: 'medium', label: 'Medium' },
    { value: 'high', label: 'High' },
];

const statusOptions: { value: TodoStatus; label: string }[] = [
    { value: 'incomplete', label: 'Incomplete' },
    { value: 'completed', label: 'Completed' },
];

const filters = reactive({
    priority: props.filters.priority ?? '',
    status: props.filters.status ?? '',
    search: props.filters.search ?? '',
});

function applyFilters(): void {
    router.get(
        todosIndex.url(),
        {
            priority: filters.priority || undefined,
            status: filters.status || undefined,
            search: filters.search || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function resetFilters(): void {
    filters.priority = '';
    filters.status = '';
    filters.search = '';
    applyFilters();
}

watch([() => filters.priority, () => filters.status], applyFilters);

let searchTimeout: ReturnType<typeof setTimeout> | undefined;
watch(
    () => filters.search,
    () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(applyFilters, 300);
    },
);

const hasActiveFilters = computed(() =>
    Boolean(filters.priority || filters.status || filters.search),
);

const priorityVariant = (priority: TodoItem['priority']) => {
    if (priority === 'high') {
        return 'destructive';
    }

    if (priority === 'low') {
        return 'secondary';
    }

    return 'default';
};

function toggleCompleted(todo: TodoItem): void {
    router.put(
        TodoController.update.url(todo.id),
        {
            title: todo.title,
            body: todo.body,
            priority: todo.priority,
            due_date: todo.due_date,
            completed: !todo.completed,
        },
        { preserveScroll: true, preserveState: true },
    );
}

const previewTodo = ref<TodoItem | null>(null);

const isPreviewOpen = computed({
    get: () => previewTodo.value !== null,
    set: (open: boolean) => {
        if (!open) {
            previewTodo.value = null;
        }
    },
});

function openPreview(todo: TodoItem): void {
    previewTodo.value = todo;
}
</script>

<template>
    <Head title="Todos" />

    <div
        class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4"
    >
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

        <section class="rounded-xl border p-4">
            <h2 class="mb-4 text-base font-medium">Filter</h2>
            <div class="grid gap-4 sm:grid-cols-4">
                <div class="grid gap-2">
                    <Label for="filter-search">Search</Label>
                    <Input
                        id="filter-search"
                        v-model="filters.search"
                        placeholder="Search title or body"
                        data-test="todo-filter-search"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="filter-priority">Priority</Label>
                    <select
                        id="filter-priority"
                        v-model="filters.priority"
                        data-test="todo-filter-priority"
                        class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">All</option>
                        <option
                            v-for="option in priorityOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div class="grid gap-2">
                    <Label for="filter-status">Status</Label>
                    <select
                        id="filter-status"
                        v-model="filters.status"
                        data-test="todo-filter-status"
                        class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">All</option>
                        <option
                            v-for="option in statusOptions"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div class="flex items-end">
                    <Button
                        v-if="hasActiveFilters"
                        variant="outline"
                        type="button"
                        data-test="todo-filter-reset"
                        @click="resetFilters"
                    >
                        Clear filters
                    </Button>
                </div>
            </div>
        </section>

        <section class="space-y-3">
            <p v-if="todos.length === 0" class="text-sm text-muted-foreground">
                {{
                    hasActiveFilters
                        ? 'No todos match your filters.'
                        : 'No todos yet.'
                }}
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

                <div class="flex shrink-0 flex-wrap gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :data-test="`todo-preview-${todo.id}`"
                        @click="openPreview(todo)"
                    >
                        Preview
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :data-test="`todo-toggle-${todo.id}`"
                        @click="toggleCompleted(todo)"
                    >
                        {{ todo.completed ? 'Mark incomplete' : 'Complete' }}
                    </Button>
                    <Button variant="outline" size="sm" as-child>
                        <Link
                            :href="TodoController.edit(todo.id)"
                            :data-test="`todo-edit-${todo.id}`"
                        >
                            Edit
                        </Link>
                    </Button>
                    <Form v-bind="TodoController.destroy.form(todo.id)">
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

        <Sheet v-model:open="isPreviewOpen">
            <SheetContent side="right" class="flex flex-col">
                <SheetHeader>
                    <SheetTitle>{{ previewTodo?.title }}</SheetTitle>
                </SheetHeader>

                <div
                    v-if="previewTodo"
                    class="flex flex-wrap items-center gap-2 px-4"
                >
                    <Badge :variant="priorityVariant(previewTodo.priority)">
                        {{ previewTodo.priority }}
                    </Badge>
                    <span class="text-xs text-muted-foreground">
                        {{ previewTodo.completed ? 'Completed' : 'Incomplete' }}
                    </span>
                    <span
                        v-if="previewTodo.due_date"
                        class="text-xs text-muted-foreground"
                    >
                        Due {{ previewTodo.due_date }}
                    </span>
                </div>

                <div class="flex-1 overflow-y-auto px-4">
                    <p
                        v-if="previewTodo?.body"
                        class="text-sm whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ previewTodo.body }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground">
                        No description.
                    </p>
                </div>

                <SheetFooter v-if="previewTodo" class="flex-row justify-end">
                    <Button
                        variant="outline"
                        :data-test="`todo-preview-toggle-${previewTodo.id}`"
                        @click="toggleCompleted(previewTodo)"
                    >
                        {{
                            previewTodo.completed
                                ? 'Mark incomplete'
                                : 'Complete'
                        }}
                    </Button>
                    <Button as-child>
                        <Link :href="TodoController.edit(previewTodo.id)">
                            Edit
                        </Link>
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    </div>
</template>
