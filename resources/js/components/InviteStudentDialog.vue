<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import InvitationController from '@/actions/App/Http/Controllers/InvitationController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const open = ref(false);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button size="sm">Invite student</Button>
        </DialogTrigger>
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Invite a student</DialogTitle>
                <DialogDescription>
                    The invitation goes to
                    <span class="clinical-num text-xs"
                        >[student ID]@student.techcampus.org</span
                    >.
                </DialogDescription>
            </DialogHeader>

            <Form
                v-bind="InvitationController.storeStudent.form()"
                :reset-on-success="true"
                @success="open = false"
                v-slot="{ errors, processing }"
                class="space-y-4"
            >
                <div class="grid gap-2">
                    <Label for="studentId">Student ID</Label>
                    <Input
                        id="studentId"
                        name="studentId"
                        type="text"
                        placeholder="1234567"
                        required
                        class="clinical-num"
                    />
                    <InputError :message="errors.studentId" />
                </div>

                <DialogFooter>
                    <Button :disabled="processing" type="submit"
                        >Send invitation</Button
                    >
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
