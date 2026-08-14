<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavSection } from '@/types';

defineProps<{
    sections: NavSection[];
}>();

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <SidebarGroup
        v-for="section in sections"
        :key="section.title"
        class="px-2 py-2"
    >
        <SidebarGroupLabel
            class="px-2 text-[10px] font-semibold tracking-[0.12em] text-sidebar-foreground/40 uppercase"
        >
            {{ section.title }}
        </SidebarGroupLabel>

        <SidebarMenu>
            <SidebarMenuItem v-for="item in section.items" :key="item.title">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentOrParentUrl(item.href)"
                    :tooltip="item.title"
                    class="relative rounded-md text-sidebar-foreground/70 hover:bg-white/5 hover:text-white data-[active=true]:bg-sidebar-accent data-[active=true]:text-white"
                >
                    <Link :href="item.href">
                        <span
                            v-if="isCurrentOrParentUrl(item.href)"
                            class="absolute inset-y-1.5 left-0 w-0.5 rounded-full bg-sidebar-primary"
                            aria-hidden="true"
                        />
                        <component :is="item.icon" v-if="item.icon" />
                        <span class="text-sm font-medium">{{
                            item.title
                        }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
