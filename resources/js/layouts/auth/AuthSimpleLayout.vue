<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-4 bg-background chart-paper p-6"
    >
        <div
            class="w-full max-w-sm overflow-hidden rounded-lg border border-border bg-card"
        >
            <!-- The same chrome that tops the chart, so sign-in belongs to it. -->
            <div class="bg-sidebar px-5 py-4">
                <Link :href="home()" class="inline-flex">
                    <AppLogo />
                </Link>
            </div>

            <div class="space-y-6 p-5">
                <div class="space-y-1">
                    <h1 class="text-base font-semibold tracking-tight">
                        {{ title }}
                    </h1>
                    <p v-if="description" class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>

                <slot />
            </div>
        </div>

        <p class="max-w-sm text-center text-xs text-muted-foreground">
            Everything charted here carries your name. Sign in with your own
            credentials.
        </p>
    </div>
</template>
