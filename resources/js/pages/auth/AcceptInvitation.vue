<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import AcceptInvitationController from '@/actions/App/Http/Controllers/AcceptInvitationController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

defineProps<{
    invitation: {
        token: string;
        email: string;
        expires_at: string;
        is_expired: boolean;
    };
}>();

defineOptions({
    layout: {
        title: 'Set up your account',
        description:
            'Choose a password. Everything you chart will be recorded under this name.',
    },
});
</script>

<template>
    <Head title="Accept Invitation" />

    <div v-if="invitation.is_expired" class="text-center text-sm">
        <p class="font-medium text-destructive">This invitation has expired.</p>
        <p class="mt-2 text-muted-foreground">
            Ask your instructor to send a new one.
        </p>
    </div>

    <Form
        v-else
        v-bind="AcceptInvitationController.store.form([invitation.token])"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input
                id="name"
                name="name"
                type="text"
                required
                autofocus
                placeholder="Your full name"
            />
            <InputError :message="errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="email">Email</Label>
            <Input
                id="email"
                type="email"
                :default-value="invitation.email"
                disabled
            />
        </div>

        <div class="grid gap-2">
            <Label for="password">Password</Label>
            <PasswordInput
                id="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="Create a secure password"
            />
            <InputError :message="errors.password" />
        </div>

        <div class="grid gap-2">
            <Label for="password_confirmation">Confirm password</Label>
            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="Confirm your password"
            />
            <InputError :message="errors.password_confirmation" />
        </div>

        <Button type="submit" class="w-full" :disabled="processing">
            <Spinner v-if="processing" />
            Create account
        </Button>
    </Form>
</template>
