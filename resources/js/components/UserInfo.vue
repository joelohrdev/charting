<script setup lang="ts">
import { computed } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';

type Props = {
    user: User;
    showEmail?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
});

const { getInitials } = useInitials();

const showAvatar = computed(
    () => props.user.avatar && props.user.avatar !== '',
);

/** Charting is attributable work; the credential travels with the name. */
const credential = computed(() => {
    if (props.user.is_admin) {
        return 'Administrator';
    }

    return props.user.role === 'student' ? 'Student nurse' : 'Instructor';
});
</script>

<template>
    <Avatar class="size-8 shrink-0 overflow-hidden rounded-md">
        <AvatarImage v-if="showAvatar" :src="user.avatar!" :alt="user.name" />
        <AvatarFallback
            class="rounded-md bg-current/10 text-xs font-semibold text-current"
        >
            {{ getInitials(user.name) }}
        </AvatarFallback>
    </Avatar>

    <div class="grid min-w-0 flex-1 text-left leading-tight">
        <span class="truncate text-sm font-medium">{{ user.name }}</span>
        <!-- An email is a literal address; a credential is a label. -->
        <span v-if="showEmail" class="truncate text-xs opacity-60">{{
            user.email
        }}</span>
        <span
            v-else
            class="truncate text-[10px] tracking-[0.08em] uppercase opacity-60"
            >{{ credential }}</span
        >
    </div>
</template>
