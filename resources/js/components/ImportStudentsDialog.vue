<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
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
import { Label } from '@/components/ui/label';

const open = ref(false);
const studentIds = ref('');

/** How many distinct IDs are in the list, so the count is visible before sending. */
const studentIdCount = computed(
    () => new Set(studentIds.value.split(/[\s,;]+/).filter(Boolean)).size,
);

/** Read a .csv or .txt file of IDs into the list, after anything already entered. */
async function loadFile(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        return;
    }

    const contents = (await file.text()).trim();
    studentIds.value = [studentIds.value.trim(), contents]
        .filter(Boolean)
        .join('\n');
    input.value = '';
}

function onSuccess(): void {
    studentIds.value = '';
    open.value = false;
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button size="sm" variant="outline">Import students</Button>
        </DialogTrigger>
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Import students</DialogTitle>
                <DialogDescription>
                    Paste student IDs, one per line or separated by commas. Each
                    gets an invitation at
                    <span class="clinical-num text-xs"
                        >[student ID]@student.techcampus.org</span
                    >. Students already registered or invited are skipped.
                </DialogDescription>
            </DialogHeader>

            <Form
                v-bind="InvitationController.importStudents.form()"
                @success="onSuccess"
                v-slot="{ errors, processing }"
                class="space-y-4"
            >
                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="studentIds">Student IDs</Label>
                        <label
                            class="cursor-pointer text-xs text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                        >
                            Load from file
                            <input
                                type="file"
                                accept=".csv,.txt,text/csv,text/plain"
                                class="sr-only"
                                @change="loadFile"
                            />
                        </label>
                    </div>
                    <textarea
                        id="studentIds"
                        v-model="studentIds"
                        name="studentIds"
                        rows="8"
                        required
                        placeholder="1234567&#10;2345678&#10;3456789"
                        class="flex w-full rounded-md border border-input bg-card px-2.5 py-2 clinical-num text-sm placeholder:text-muted-foreground/70 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    />
                    <InputError :message="errors.studentIds" />
                </div>

                <DialogFooter>
                    <Button
                        :disabled="processing || studentIdCount === 0"
                        type="submit"
                    >
                        {{
                            studentIdCount === 1
                                ? 'Send 1 invitation'
                                : `Send ${studentIdCount} invitations`
                        }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
