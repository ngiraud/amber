<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InputField from '@/components/InputField.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Button } from '@/components/ui/button';
import { DateTimePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select';
import { Sheet, SheetContent, SheetFooter, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { useDateFormat } from '@/composables/useDateFormat';
import { usePastSessionDefaults } from '@/composables/usePastSessionDefaults';
import { useSessionGaps } from '@/composables/useSessionGaps';
import { t } from '@/composables/useTranslation';
import { formatMinutes } from '@/lib/utils';
import * as sessionRoutes from '@/routes/sessions';
import type { Session, SessionGap } from '@/types';

const page = usePage();
const props = defineProps<{ open?: boolean; date?: string; lastEndedAt?: string | null; session?: Session }>();
const emit = defineEmits<{ 'update:open': [value: boolean] }>();

// The project of an edited session may be archived, hence missing from the active ones
const projects = computed(() => {
    const active = page.props.projects ?? [];
    const current = props.session?.project;

    return current && !active.some((project) => project.id === current.id) ? [current, ...active] : active;
});

const { getDefaults, toPickerValue } = usePastSessionDefaults();
const { gaps, loadGaps } = useSessionGaps();
const { formatTime } = useDateFormat();

const open = ref(props.open ?? false);

const form = useForm({
    project_id: '',
    started_at: '',
    ended_at: '',
    description: '',
    notes: '',
});

watch(
    () => props.open,
    (val) => {
        if (val !== undefined) {
            open.value = val;
        }
    },
);

watch(open, (val) => emit('update:open', val));

function prepareForm(): void {
    form.clearErrors();

    if (props.session) {
        Object.assign(form, {
            project_id: props.session.project_id,
            started_at: toPickerValue(props.session.started_at),
            ended_at: toPickerValue(props.session.ended_at ?? Date.now()),
            description: props.session.description ?? '',
            notes: props.session.notes ?? '',
        });

        router.reload({ only: ['projects'] });

        return;
    }

    form.started_at = '';
    form.ended_at = '';

    router.reload({ only: ['projects', 'activeSession', 'todayLastSessionEnd'], onSuccess: fillEmptyTimes });
}

// Immediate because the sheet can be mounted already open
watch(
    open,
    (val) => {
        if (val) {
            prepareForm();
        }
    },
    { immediate: true },
);

// Skipped when the user already picked a time while the defaults were loading
function fillEmptyTimes(): void {
    if (form.started_at || form.ended_at) {
        return;
    }

    Object.assign(form, getDefaults(props.date, props.lastEndedAt));
}

// Suggestions follow the selected day
watch(
    () => (open.value ? form.started_at.slice(0, 10) : ''),
    (day) => loadGaps(day, props.session?.id),
    { immediate: true },
);

function gapTimes(gap: SessionGap): { started_at: string; ended_at: string } {
    return { started_at: toPickerValue(gap.started_at), ended_at: toPickerValue(gap.ended_at) };
}

function isSelected(gap: SessionGap): boolean {
    const times = gapTimes(gap);

    return form.started_at === times.started_at && form.ended_at === times.ended_at;
}

function selectGap(gap: SessionGap): void {
    Object.assign(form, gapTimes(gap));
    form.clearErrors('started_at', 'ended_at');
}

function submit(): void {
    form.submit(props.session ? sessionRoutes.updateManual(props.session) : sessionRoutes.store(), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
        onError: () => {
            router.reload({ only: ['projects'] });
        },
    });
}
</script>

<template>
    <Sheet v-model:open="open">
        <SheetTrigger v-if="$slots.default" as-child>
            <slot />
        </SheetTrigger>

        <SheetContent class="sm:max-w-md">
            <SheetHeader>
                <SheetTitle>{{ t(session ? 'app.session.edit' : 'app.session.log_past') }}</SheetTitle>
            </SheetHeader>

            <div class="mt-6 flex flex-col gap-5 px-4">
                <div class="flex flex-col gap-2">
                    <Label for="past-project_id">{{ t('app.session.project') }}</Label>
                    <NativeSelect id="past-project_id" v-model="form.project_id" required>
                        <NativeSelectOption value="" disabled>{{ t('app.common.select_project') }}</NativeSelectOption>
                        <NativeSelectOption v-for="project in projects" :key="project.id" :value="project.id">
                            {{ project.client?.name }} — {{ project.name }}
                        </NativeSelectOption>
                    </NativeSelect>
                    <p v-if="form.errors.project_id" class="text-sm text-destructive">{{ form.errors.project_id }}</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <InputField :label="t('app.common.start')" :error="form.errors.started_at">
                        <DateTimePicker v-model="form.started_at" />
                    </InputField>

                    <InputField :label="t('app.common.end')" :error="form.errors.ended_at">
                        <DateTimePicker v-model="form.ended_at" />
                    </InputField>
                </div>

                <div v-if="gaps.length" class="flex flex-col gap-2">
                    <p class="text-xs text-muted-foreground">{{ t('app.session.gaps') }}</p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-for="gap in gaps"
                            :key="gap.started_at"
                            type="button"
                            size="sm"
                            :variant="isSelected(gap) ? 'default' : 'outline'"
                            :aria-pressed="isSelected(gap)"
                            @click="selectGap(gap)"
                        >
                            {{ formatTime(gap.started_at) }} → {{ formatTime(gap.ended_at) }}
                            <span class="opacity-60">{{ formatMinutes(gap.minutes) }}</span>
                        </Button>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <Label for="past-description"
                        >{{ t('app.common.description') }} <span class="text-muted-foreground">({{ t('app.common.optional') }})</span></Label
                    >
                    <Input id="past-description" v-model="form.description" type="text" :placeholder="t('app.session.description_placeholder')" />
                    <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                </div>

                <div class="flex flex-col gap-2">
                    <Label
                        >{{ t('app.common.notes') }} <span class="text-muted-foreground">({{ t('app.common.optional') }})</span></Label
                    >
                    <RichTextEditor v-model="form.notes" :placeholder="t('app.session.additional_notes_placeholder')" />
                </div>

                <SheetFooter class="px-0">
                    <Button class="w-full" :disabled="form.processing" @click="submit">
                        {{ form.processing ? t('app.common.saving') : t(session ? 'app.common.save_changes' : 'app.session.add') }}
                    </Button>
                </SheetFooter>
            </div>
        </SheetContent>
    </Sheet>
</template>
