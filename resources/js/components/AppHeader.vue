<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import ImpersonationBanner from '@/components/ImpersonationBanner.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useClock } from '@/composables/useClock';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { getInitials } from '@/composables/useInitials';
import { useNavigation } from '@/composables/useNavigation';
import { chartLongDate, chartTime } from '@/lib/clinical';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import type { Auth, BreadcrumbItem, NavItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

const props = withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage<{ auth: Auth }>();
const user = computed(() => page.props.auth.user);

const { sections, items } = useNavigation();
const { isCurrentOrParentUrl } = useCurrentUrl();
const { now } = useClock();

/** How the signed-in user is credentialled, shown beside the chart context. */
const credential = computed(() => {
    if (user.value?.is_admin) {
        return 'Administrator';
    }

    return user.value?.role === 'student' ? 'Student nurse' : 'Instructor';
});

const navLinkClass = (href: NavItem['href']): string =>
    cn(
        'relative flex h-full items-center gap-2 px-3 text-xs font-semibold tracking-[0.08em] uppercase transition-colors',
        isCurrentOrParentUrl(href)
            ? 'text-white'
            : 'text-white/55 hover:text-white',
    );
</script>

<template>
    <header class="sticky top-0 z-40">
        <ImpersonationBanner />

        <!-- Toolbar: the instrument chrome the chart hangs from. -->
        <div class="bg-sidebar text-sidebar-foreground">
            <div
                class="mx-auto flex h-14 w-full max-w-[1600px] items-stretch gap-2 px-4"
            >
                <!-- Mobile navigation -->
                <div class="flex items-center lg:hidden">
                    <Sheet>
                        <SheetTrigger
                            class="-ml-1 inline-flex size-9 items-center justify-center rounded-md text-white/70 transition-colors hover:bg-white/10 hover:text-white"
                        >
                            <Menu class="size-5" />
                            <span class="sr-only">Open navigation</span>
                        </SheetTrigger>
                        <SheetContent
                            side="left"
                            class="w-72 border-sidebar-border bg-sidebar p-0 text-sidebar-foreground"
                        >
                            <SheetHeader
                                class="border-b border-sidebar-border px-4 py-3.5 text-left"
                            >
                                <SheetTitle class="sr-only"
                                    >Navigation</SheetTitle
                                >
                                <AppLogo />
                            </SheetHeader>
                            <nav class="space-y-5 px-3 py-4">
                                <div
                                    v-for="section in sections"
                                    :key="section.title"
                                    class="space-y-1"
                                >
                                    <p
                                        class="px-2 text-[10px] font-semibold tracking-[0.12em] text-white/35 uppercase"
                                    >
                                        {{ section.title }}
                                    </p>
                                    <Link
                                        v-for="item in section.items"
                                        :key="item.title"
                                        :href="item.href"
                                        :class="
                                            cn(
                                                'flex items-center gap-3 rounded-md px-2 py-2 text-sm font-medium transition-colors',
                                                isCurrentOrParentUrl(item.href)
                                                    ? 'bg-sidebar-accent text-white'
                                                    : 'text-white/65 hover:bg-white/5 hover:text-white',
                                            )
                                        "
                                    >
                                        <component
                                            :is="item.icon"
                                            v-if="item.icon"
                                            class="size-4"
                                        />
                                        {{ item.title }}
                                    </Link>
                                </div>
                            </nav>
                        </SheetContent>
                    </Sheet>
                </div>

                <Link
                    :href="dashboard()"
                    class="flex items-center rounded-md focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
                >
                    <AppLogo />
                </Link>

                <span
                    class="my-3 ml-2 hidden w-px bg-white/10 lg:block"
                    aria-hidden="true"
                />

                <!-- Desktop navigation -->
                <nav class="hidden items-stretch lg:flex">
                    <Link
                        v-for="item in items"
                        :key="item.title"
                        :href="item.href"
                        :class="navLinkClass(item.href)"
                    >
                        <component
                            :is="item.icon"
                            v-if="item.icon"
                            class="size-4"
                        />
                        {{ item.title }}
                        <span
                            v-if="isCurrentOrParentUrl(item.href)"
                            class="absolute inset-x-2 bottom-0 h-0.5 bg-sidebar-primary"
                        />
                    </Link>
                </nav>

                <div class="ml-auto flex items-center gap-3">
                    <!-- Charted time, always visible: every entry is stamped with it. -->
                    <div class="hidden text-right sm:block">
                        <div
                            class="clinical-num text-base leading-none font-semibold text-white"
                        >
                            {{ chartTime(now) }}
                        </div>
                        <div
                            class="mt-1 text-[10px] tracking-[0.08em] text-white/45 uppercase"
                        >
                            {{ chartLongDate(now) }}
                        </div>
                    </div>

                    <span
                        class="my-3 hidden w-px bg-white/10 sm:block"
                        aria-hidden="true"
                    />

                    <DropdownMenu>
                        <DropdownMenuTrigger
                            class="flex items-center gap-2 rounded-md px-1.5 py-1 transition-colors hover:bg-white/10 focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
                        >
                            <Avatar class="size-8 rounded-md">
                                <AvatarImage
                                    v-if="user.avatar"
                                    :src="user.avatar"
                                    :alt="user.name"
                                />
                                <AvatarFallback
                                    class="rounded-md bg-white/10 text-xs font-semibold text-white"
                                >
                                    {{ getInitials(user.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <span class="hidden text-left md:grid">
                                <span
                                    class="max-w-36 truncate text-xs font-semibold text-white"
                                    >{{ user.name }}</span
                                >
                                <span
                                    class="text-[10px] tracking-[0.08em] text-white/45 uppercase"
                                    >{{ credential }}</span
                                >
                            </span>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="w-60">
                            <UserMenuContent :user="user" />
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </div>

        <!-- Context strip: where in the chart you are. -->
        <div class="border-b border-border bg-card">
            <div
                class="mx-auto flex h-10 w-full max-w-[1600px] items-center justify-between gap-4 px-4"
            >
                <Breadcrumbs
                    v-if="props.breadcrumbs.length > 0"
                    :breadcrumbs="props.breadcrumbs"
                />
                <span v-else />

                <span
                    class="hidden shrink-0 items-center gap-2 sm:flex"
                    aria-label="Documentation session"
                >
                    <span class="size-1.5 rounded-full bg-success" />
                    <span class="chart-label">Charting as {{ user.name }}</span>
                </span>
            </div>
        </div>
    </header>
</template>
