<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard, home, login } from '@/routes';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    status: number;
}>();

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: "You don't have access",
        description: "You don't have permission to view this page.",
    },
    404: {
        title: 'Page not found',
        description: "The page you're looking for doesn't exist.",
    },
    419: {
        title: 'Page expired',
        description: 'Your session expired. Please try again.',
    },
    429: {
        title: 'Too many requests',
        description: 'Please slow down and try again in a moment.',
    },
    500: {
        title: 'Something went wrong',
        description: 'An unexpected error occurred on our end.',
    },
    503: {
        title: 'Service unavailable',
        description: "We're down for maintenance. Please check back soon.",
    },
};

const message = messages[props.status] ?? {
    title: 'Unexpected error',
    description: 'Something went wrong while handling your request.',
};
</script>

<template>
    <Head :title="`${status} - ${message.title}`" />

    <div
        class="flex min-h-screen flex-col items-center justify-center gap-6 bg-background p-6 text-center"
    >
        <p class="text-sm font-medium text-muted-foreground">
            Error {{ status }}
        </p>
        <h1 class="text-2xl font-semibold">{{ message.title }}</h1>
        <p class="max-w-sm text-sm text-muted-foreground">
            {{ message.description }}
        </p>

        <Button as-child>
            <Link v-if="$page.props.auth.user" :href="dashboard()">
                Go to dashboard
            </Link>
            <Link v-else :href="login()">Log in</Link>
        </Button>
        <Link :href="home()" class="text-sm text-muted-foreground underline">
            Back to homepage
        </Link>
    </div>
</template>
