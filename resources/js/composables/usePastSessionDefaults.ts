import { usePage } from '@inertiajs/vue3';
import { useDateFormat } from '@/composables/useDateFormat';

interface PastSessionTimes {
    started_at: string;
    ended_at: string;
}

const MINUTE = 60 * 1000;

export function usePastSessionDefaults() {
    const page = usePage();
    const { formatDateTimeISO } = useDateFormat();

    // "YYYY-MM-DDTHH:mm" in the display timezone, as expected by DateTimePicker
    function toPickerValue(instant: string | number): string {
        return formatDateTimeISO(new Date(instant).toISOString()).slice(0, 16).replace(' ', 'T');
    }

    function addOneHour(pickerValue: string): string {
        return new Date(Date.parse(`${pickerValue}:00Z`) + 60 * MINUTE).toISOString().slice(0, 16);
    }

    // From the end of today's last session until now, or until the running session started
    function todayDefaults(): PastSessionTimes {
        const activeSession = page.props.activeSession;
        const lastEnd = page.props.todayLastSessionEnd;
        const end = activeSession ? Date.parse(activeSession.started_at) : Date.now();
        const hasGap = !!lastEnd && end - Date.parse(lastEnd) >= MINUTE;

        return {
            started_at: toPickerValue(hasGap ? lastEnd : end - 60 * MINUTE),
            ended_at: toPickerValue(end),
        };
    }

    // One hour following the last session of that day, or starting at 9:00
    function pastDayDefaults(date: string, lastEnd?: string | null): PastSessionTimes {
        const lastEndValue = lastEnd ? toPickerValue(lastEnd) : '';
        const startedAt = lastEndValue.startsWith(date) ? lastEndValue : `${date}T09:00`;

        return { started_at: startedAt, ended_at: addOneHour(startedAt) };
    }

    function getDefaults(date?: string, lastEnd?: string | null): PastSessionTimes {
        const isToday = !date || date === toPickerValue(Date.now()).slice(0, 10);

        return isToday ? todayDefaults() : pastDayDefaults(date, lastEnd);
    }

    return { getDefaults, toPickerValue };
}
