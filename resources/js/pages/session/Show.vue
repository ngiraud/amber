<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowLeftIcon, PencilIcon } from 'lucide-vue-next';
import { computed } from 'vue';
import ActivityLog from '@/components/ActivityLog.vue';
import LogPastSessionSheet from '@/components/LogPastSessionSheet.vue';
import PageHeader from '@/components/PageHeader.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import SessionNotesDialog from '@/components/SessionNotesDialog.vue';
import SessionTimer from '@/components/SessionTimer.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useDateFormat } from '@/composables/useDateFormat';
import { t } from '@/composables/useTranslation';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Session } from '@/types';

const props = defineProps<{
    session: Session;
    backUrl: string;
}>();

const { formatDate, formatDateTime } = useDateFormat();

function formatMinutes(minutes: number | null): string {
    if (!minutes) {
        return '—';
    }

    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    if (h === 0) {
        return `${m}m`;
    }

    if (m === 0) {
        return `${h}h`;
    }

    return `${h}h${String(m).padStart(2, '0')}m`;
}

const sessionBreadcrumb = computed(() => {
    const project = props.session.project;
    const context = project ? `${project.client?.name ?? ''} — ${project.name}` : '';
    const date = formatDate(props.session.started_at);
    const isActive = props.session.ended_at === null ? ` · ${t('app.session.active_badge')}` : '';

    return [t('app.nav.sessions'), context, `${date}${isActive}`].filter(Boolean);
});
</script>

<template>
    <AppLayout :title="t('app.nav.sessions')" :breadcrumb="sessionBreadcrumb">
        <template #header>
            <PageHeader :title="session.project?.client?.name + ' — ' + session.project?.name">
                <template #actions>
                    <LogPastSessionSheet v-if="session.is_editable" :session="session">
                        <Button variant="outline" size="sm">
                            <PencilIcon class="mr-1.5 size-3.5" />
                            {{ t('app.common.edit') }}
                        </Button>
                    </LogPastSessionSheet>
                    <Button variant="outline" size="sm" @click="router.visit(props.backUrl)">
                        <ArrowLeftIcon class="mr-1.5 size-3.5" />
                        {{ t('app.common.back') }}
                    </Button>
                </template>
            </PageHeader>
        </template>

        <Card class="shrink-0">
            <CardContent>
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span
                            v-if="session.project?.color"
                            class="size-2.5 shrink-0 rounded-full"
                            :style="{ backgroundColor: session.project.color }"
                        />
                        <p class="text-sm font-medium">{{ session.project?.client?.name }} — {{ session.project?.name }}</p>
                    </div>

                    <Badge v-if="session.ended_at === null" class="bg-green-500 text-white">{{ t('app.session.active_badge') }}</Badge>
                    <Badge v-else-if="session.is_validated" variant="secondary">{{ t('app.session.validated_badge') }}</Badge>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div>
                        <p class="text-xs text-muted-foreground">{{ t('app.session.started') }}</p>
                        <p class="mt-0.5">{{ formatDateTime(session.started_at) }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">{{ t('app.session.ended') }}</p>
                        <p class="mt-0.5">{{ session.ended_at ? formatDateTime(session.ended_at) : '—' }}</p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">{{ t('app.session.duration') }}</p>
                        <p class="mt-0.5 font-mono">
                            <SessionTimer v-if="session.ended_at === null" :started-at="session.started_at" />
                            <span v-else>{{ formatMinutes(session.rounded_minutes) }}</span>
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-muted-foreground">{{ t('app.session.source') }}</p>
                        <p class="mt-0.5">{{ session.source.label }}</p>
                    </div>
                </div>

                <div v-if="session.description" class="mt-4">
                    <p class="text-xs text-muted-foreground">{{ t('app.common.description') }}</p>
                    <p class="mt-0.5 text-sm">{{ session.description }}</p>
                </div>
            </CardContent>
        </Card>

        <div class="mt-6">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold">{{ t('app.common.notes') }}</h2>
                <SessionNotesDialog :session="session">
                    <Button variant="outline" size="sm">
                        {{ session.notes ? t('app.session.edit_notes') : t('app.session.add_notes_btn') }}
                    </Button>
                </SessionNotesDialog>
            </div>

            <RichTextEditor v-if="session.notes" :model-value="session.notes" :editable="false" />
            <p v-else class="text-sm text-muted-foreground">{{ t('app.session.no_notes') }}</p>
        </div>

        <div v-if="session.source.label === 'Auto'" class="mt-8 flex min-h-30 flex-1 flex-col">
            <h2 class="shrink-0 text-base font-semibold">{{ t('app.session.activity_events') }}</h2>

            <div class="mt-3 min-h-0 flex-1">
                <ActivityLog />
            </div>
        </div>
    </AppLayout>
</template>
