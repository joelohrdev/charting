<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Upload } from 'lucide-vue-next';
import { ref } from 'vue';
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
import patients from '@/routes/patients';

const open = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

const form = useForm<{ file: File | null }>({ file: null });

const onFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    form.file = target.files?.[0] ?? null;
};

const submit = () => {
    if (!form.file) {
        return;
    }

    form.post(patients.import().url, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();

            if (fileInput.value) {
                fileInput.value.value = '';
            }

            open.value = false;
        },
    });
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button size="sm" variant="secondary">
                <Upload class="size-4" /> Import CSV
            </Button>
        </DialogTrigger>
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Import patients</DialogTitle>
                <DialogDescription>
                    Each row opens one chart. The file needs these columns, in
                    any order:
                </DialogDescription>
            </DialogHeader>

            <p
                class="rounded-md border border-border bg-panel px-3 py-2 clinical-num text-xs leading-relaxed text-muted-foreground"
            >
                name, gender, birth_date, mrn, room, admission_date,
                attending_md, diagnosis, diet_order, activity_level, procedure,
                status, isolation, unit
            </p>

            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="file">CSV file</Label>
                    <input
                        id="file"
                        ref="fileInput"
                        type="file"
                        accept=".csv,text/csv"
                        class="flex h-9 w-full rounded-md border border-input bg-card px-2.5 py-1 text-sm file:mr-2 file:border-0 file:bg-transparent file:text-sm file:font-medium"
                        @change="onFileChange"
                    />
                    <InputError :message="form.errors.file" />
                </div>

                <DialogFooter>
                    <Button
                        type="submit"
                        :disabled="!form.file || form.processing"
                    >
                        Import patients
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
