<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    useSidebar,
} from '@/components/ui/sidebar';
import { useClock } from '@/composables/useClock';
import { useNavigation } from '@/composables/useNavigation';
import { chartLongDate, chartTime } from '@/lib/clinical';
import { dashboard } from '@/routes';

const { sections } = useNavigation();
const { now } = useClock();
const { state } = useSidebar();
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar" class="border-sidebar-border">
        <SidebarHeader class="border-b border-sidebar-border px-3 py-3">
            <Link
                :href="dashboard()"
                class="rounded-md focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
            >
                <AppLogo :show-wordmark="state === 'expanded'" />
            </Link>
        </SidebarHeader>

        <SidebarContent class="gap-0">
            <NavMain :sections="sections" />
        </SidebarContent>

        <SidebarFooter class="gap-3 border-t border-sidebar-border p-3">
            <!-- Charted time, mirrored from the toolbar so the rail stands alone. -->
            <div
                v-if="state === 'expanded'"
                class="rounded-md bg-white/5 px-3 py-2"
            >
                <p
                    class="clinical-num text-lg leading-none font-semibold text-white"
                >
                    {{ chartTime(now) }}
                </p>
                <p
                    class="mt-1 text-[10px] tracking-[0.08em] text-sidebar-foreground/50 uppercase"
                >
                    {{ chartLongDate(now) }}
                </p>
            </div>

            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
