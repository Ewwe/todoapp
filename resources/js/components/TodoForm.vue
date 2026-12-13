<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { RouteFormDefinition } from '@/wayfinder';

export type TodoPriority = 'low' | 'medium' | 'high';

export type TodoItem = {
    id: number;
    priority: TodoPriority;
    due_date: string | null;
    title: string;
    body: string | null;
    completed: boolean;
};

const priorities: { value: TodoPriority; label: string }[] = [
    { value: 'low', label: 'Low' },
    { value: 'medium', label: 'Medium' },
    { value: 'high', label: 'High' },
];

const props = withDefaults(
    defineProps<{
        form: RouteFormDefinition<'post'>;
        todo?: TodoItem;
        submitLabel: string;
        resetOnSuccess?: boolean;
    }>(),
    {
        resetOnSuccess: false,
    },
);

const emit = defineEmits<{ success: [] }>();

const formKey = ref(0);
const body = ref(props.todo?.body ?? '');
const priority = ref<TodoPriority>(props.todo?.priority ?? 'medium');
const completed = ref(props.todo?.completed ?? false);

function handleSuccess(): void {
    if (props.resetOnSuccess) {
        body.value = '';
        priority.value = 'medium';
        completed.value = false;
        formKey.value += 1;
    }

    emit('success');
}
</script>

<template>
    <Form
        :key="formKey"
        v-bind="form"
        class="space-y-4"
        :on-success="handleSuccess"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-2">
            <Label for="title">Title</Label>
            <Input
                id="title"
                name="title"
                :default-value="todo?.title"
                required
                placeholder="What needs to be done?"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-2">
            <Label for="body">Body</Label>
            <textarea
                id="body"
                v-model="body"
                name="body"
                rows="4"
                placeholder="Details"
                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
            />
            <InputError :message="errors.body" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="priority">Priority</Label>
                <select
                    id="priority"
                    v-model="priority"
                    name="priority"
                    required
                    class="h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option
                        v-for="option in priorities"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="errors.priority" />
            </div>

            <div class="grid gap-2">
                <Label for="due_date">Due date</Label>
                <Input
                    id="due_date"
                    name="due_date"
                    type="date"
                    :default-value="todo?.due_date ?? ''"
                />
                <InputError :message="errors.due_date" />
            </div>
        </div>

        <div class="flex items-center gap-2">
            <input
                id="completed"
                v-model="completed"
                name="completed"
                type="checkbox"
                value="1"
                class="size-4 rounded border border-input"
            />
            <Label for="completed">Completed</Label>
        </div>
        <InputError :message="errors.completed" />

        <Button type="submit" :disabled="processing" data-test="todo-submit">
            <Spinner v-if="processing" />
            {{ submitLabel }}
        </Button>
    </Form>
</template>
