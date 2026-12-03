<script setup lang="ts">
import type { DateValue } from 'reka-ui';
import { parseDate } from '@internationalized/date';
import { CalendarIcon } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Input } from '@/components/ui/input';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { useDateFormat } from '@/composables/useDateFormat';
import { t } from '@/composables/useTranslation';

const props = defineProps<{
    modelValue?: string
    placeholder?: string
}>()

const emit = defineEmits<{ 'update:modelValue': [value: string] }>()

const open = ref(false)
const { formatDate, formatTime, toLocalDateString } = useDateFormat()

const datePart = computed(() => props.modelValue?.slice(0, 10) ?? '')
const timePart = computed(() => props.modelValue?.slice(11) || '09:00')

const hours = computed(() => timePart.value.split(':')[0] ?? '09')
const minutes = computed(() => timePart.value.split(':')[1] ?? '00')

const dateValue = computed<DateValue | undefined>(() => {
    return datePart.value ? parseDate(datePart.value) : undefined
})

const displayValue = computed(() => {
    if (!props.modelValue) {
        return props.placeholder ?? t('app.common.pick_date_time')
    }

    return `${formatDate(props.modelValue)} ${formatTime(props.modelValue)}`
})

function onDateSelect(value: DateValue | undefined): void {
    if (value) {
        emit('update:modelValue', `${value.toString()}T${timePart.value}`)
    }
}

type TimeUnit = 'hours' | 'minutes'

const units: { name: TimeUnit, max: number }[] = [
    { name: 'hours', max: 23 },
    { name: 'minutes', max: 59 },
]

// Raw text of the field being edited, so that typing is not reformatted until blur
const draft = ref<{ name: TimeUnit, value: string } | null>(null)

function fieldValue(name: TimeUnit): string {
    if (draft.value?.name === name) {
        return draft.value.value
    }

    return name === 'hours' ? hours.value : minutes.value
}

function onTimeInput(name: TimeUnit, max: number, event: Event): void {
    const value = (event.target as HTMLInputElement).value
    draft.value = { name, value }

    if (value === '') {
        return
    }

    const padded = String(Math.min(Math.max(Math.trunc(Number(value)), 0), max)).padStart(2, '0')
    const date = datePart.value || toLocalDateString(new Date())
    const time = name === 'hours' ? `${padded}:${minutes.value}` : `${hours.value}:${padded}`

    emit('update:modelValue', `${date}T${time}`)
}

function onTimeFocus(event: FocusEvent): void {
    (event.target as HTMLInputElement).select()
}
</script>

<template>
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <Button
                variant="outline"
                class="w-full justify-start text-left font-normal dark:bg-input/30 dark:hover:bg-input/50"
                :class="{ 'text-muted-foreground': !modelValue }"
            >
                <CalendarIcon class="size-4 shrink-0" />
                {{ displayValue }}
            </Button>
        </PopoverTrigger>
        <PopoverContent class="w-auto p-0" align="start">
            <Calendar
                :model-value="dateValue"
                layout="month-and-year"
                @update:model-value="onDateSelect"
            />
            <div class="flex items-center justify-center gap-1.5 border-t px-4 py-3">
                <template v-for="(unit, index) in units" :key="unit.name">
                    <span v-if="index > 0" class="text-muted-foreground font-medium">:</span>
                    <Input
                        type="number"
                        class="w-20 text-center"
                        min="0"
                        :max="unit.max"
                        :aria-label="t(`app.session.${unit.name}`)"
                        :model-value="fieldValue(unit.name)"
                        @input="onTimeInput(unit.name, unit.max, $event)"
                        @focus="onTimeFocus"
                        @blur="draft = null"
                    />
                </template>
            </div>
        </PopoverContent>
    </Popover>
</template>
