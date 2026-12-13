<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import TodoController from '@/actions/App/Http/Controllers/TodoController';
import type { TodoItem } from '@/components/TodoForm.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';

defineProps<{
    todo: TodoItem;
}>();

const emit = defineEmits<{
    preview: [todo: TodoItem];
    toggle: [todo: TodoItem];
    edit: [todo: TodoItem];
}>();
</script>

<template>
    <div class="flex flex-wrap gap-2">
        <Button
            variant="outline"
            size="sm"
            :data-test="`todo-preview-${todo.id}`"
            @click="emit('preview', todo)"
        >
            Preview
        </Button>
        <Button
            variant="outline"
            size="sm"
            :data-test="`todo-toggle-${todo.id}`"
            @click="emit('toggle', todo)"
        >
            {{ todo.completed ? 'Mark incomplete' : 'Complete' }}
        </Button>
        <Button
            variant="outline"
            size="sm"
            :data-test="`todo-edit-${todo.id}`"
            @click="emit('edit', todo)"
        >
            Edit
        </Button>

        <Dialog>
            <DialogTrigger as-child>
                <Button
                    type="button"
                    variant="destructive"
                    size="sm"
                    :data-test="`todo-delete-trigger-${todo.id}`"
                >
                    Delete
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Delete this todo?</DialogTitle>
                    <DialogDescription>
                        "{{ todo.title }}" will be permanently deleted. This
                        cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary">Cancel</Button>
                    </DialogClose>
                    <Form v-bind="TodoController.destroy.form(todo.id)">
                        <Button
                            type="submit"
                            variant="destructive"
                            :data-test="`todo-delete-${todo.id}`"
                        >
                            Delete
                        </Button>
                    </Form>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
