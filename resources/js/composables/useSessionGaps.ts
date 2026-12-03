import { ref } from 'vue';
import * as sessionRoutes from '@/routes/sessions';
import type { SessionGap } from '@/types';

export function useSessionGaps() {
    const gaps = ref<SessionGap[]>([]);
    let controller: AbortController | null = null;

    // Suggestions are optional: on failure the form simply stays without them
    async function loadGaps(date: string, exceptSessionId?: string): Promise<void> {
        controller?.abort();
        gaps.value = [];

        if (!date) {
            return;
        }

        const current = new AbortController();
        controller = current;

        try {
            const response = await fetch(sessionRoutes.gaps.url({ query: { date, except: exceptSessionId } }), {
                headers: { Accept: 'application/json' },
                signal: current.signal,
            });

            if (response.ok) {
                const data = (await response.json()) as { gaps: SessionGap[] };

                if (controller === current) {
                    gaps.value = data.gaps;
                }
            }
        } catch {
            // Aborted or unreachable
        }
    }

    return { gaps, loadGaps };
}
