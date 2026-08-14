<script setup lang="ts">
import { Form, usePage } from '@inertiajs/vue3';
import { UserCheck } from 'lucide-vue-next';
import { computed } from 'vue';
import impersonate from '@/routes/impersonate';
import type { Auth } from '@/types';

const page = usePage<{ auth: Auth }>();

const impersonator = computed(() => page.props.auth?.impersonator);
const user = computed(() => page.props.auth?.user);
</script>

<template>
    <!--
        Deliberately loud. Charting is attributable work, so it must never be
        ambiguous whose account the entries would be signed with.
    -->
    <div
        v-if="impersonator"
        class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 bg-warning px-4 py-1.5 text-warning-foreground"
    >
        <p class="flex items-center gap-2 text-xs font-semibold">
            <UserCheck class="size-4 shrink-0" />
            Signed in as {{ user.name }} — anything you chart is recorded under
            their name.
        </p>

        <Form
            v-bind="impersonate.destroy.form()"
            #default="{ processing }"
            class="contents"
        >
            <button
                type="submit"
                :disabled="processing"
                class="rounded-sm bg-warning-foreground/15 px-2 py-0.5 text-[11px] font-semibold tracking-[0.08em] uppercase transition-colors hover:bg-warning-foreground/25 disabled:opacity-50"
            >
                Back to {{ impersonator.name }}
            </button>
        </Form>
    </div>
</template>
