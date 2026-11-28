<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import CalendarSourceList from '@/Components/Organisms/CalendarSourceList.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import InterruptionList from '@/Components/Organisms/InterruptionList.vue';
import WeatherAlertSourceList from '@/Components/Organisms/WeatherAlertSourceList.vue';
import type { CalendarSource, Interruption, WeatherAlertSource } from '@/Types/models';

export default defineComponent({
    name: 'InterruptionsIndexPage',
    components: { ButtonLink, CalendarSourceList, ConfirmDialog, Head, InterruptionList, PageHeader, WeatherAlertSourceList },
    props: {
        now: {
            type: Array as PropType<Interruption[]>,
            required: true,
        },
        scheduled: {
            type: Array as PropType<Interruption[]>,
            required: true,
        },
        ended: {
            type: Array as PropType<Interruption[]>,
            required: true,
        },
        weatherSources: {
            type: Array as PropType<WeatherAlertSource[]>,
            required: true,
        },
        calendarSources: {
            type: Array as PropType<CalendarSource[]>,
            required: true,
        },
    },
    data() {
        return {
            clearing: null as Interruption | null,
            deleting: null as Interruption | null,
            actionForm: useForm({}),
            checkingSource: null as string | null,
            deletingSource: null as WeatherAlertSource | null,
            sourceForm: useForm({}),
            readingCalendar: null as string | null,
            deletingCalendar: null as CalendarSource | null,
            calendarForm: useForm({}),
        };
    },
    computed: {
        weatherError(): string | undefined {
            return (this.sourceForm.errors as Record<string, string | undefined>).weather;
        },
        calendarError(): string | undefined {
            return (this.calendarForm.errors as Record<string, string | undefined>).calendar;
        },
    },
    methods: {
        checkSource(source: WeatherAlertSource): void {
            this.checkingSource = source.id;
            this.sourceForm.post(`/weather-alert-sources/${source.id}/refresh`, {
                preserveScroll: true,
                onFinish: () => {
                    this.checkingSource = null;
                },
            });
        },
        readCalendar(source: CalendarSource): void {
            this.readingCalendar = source.id;
            this.calendarForm.post(`/calendar-sources/${source.id}/refresh`, {
                preserveScroll: true,
                onFinish: () => {
                    this.readingCalendar = null;
                },
            });
        },
        destroyCalendar(): void {
            if (!this.deletingCalendar) {
                return;
            }

            this.calendarForm.delete(`/calendar-sources/${this.deletingCalendar.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.deletingCalendar = null;
                },
            });
        },
        destroySource(): void {
            if (!this.deletingSource) {
                return;
            }

            this.sourceForm.delete(`/weather-alert-sources/${this.deletingSource.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.deletingSource = null;
                },
            });
        },
        clear(): void {
            if (!this.clearing) {
                return;
            }

            this.actionForm.post(`/interruptions/${this.clearing.id}/clear`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.clearing = null;
                },
            });
        },
        destroy(): void {
            if (!this.deleting) {
                return;
            }

            this.actionForm.delete(`/interruptions/${this.deleting.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.deleting = null;
                },
            });
        },
    },
});
</script>

<template>
    <Head title="Interruptions" />

    <PageHeader
        title="Interruptions"
        description="Interruptions cut into a screen's playlist: messages you send, severe weather alerts and upcoming calendar events. Each shows straight away, then repeats every few minutes until it stops, on screens that allow interruptions. Devices check about every 30 seconds."
    >
        <template #actions>
            <ButtonLink href="/interruptions/create">Send a message</ButtonLink>
        </template>
    </PageHeader>

    <section class="interruptions-page__section" aria-labelledby="interruptions-now">
        <h2 id="interruptions-now" class="interruptions-page__heading">Now</h2>
        <p v-if="now.length === 0" class="interruptions-page__empty">Nothing is interrupting your screens.</p>
        <InterruptionList v-else :interruptions="now" @clear="clearing = $event" @delete="deleting = $event" />
    </section>

    <section v-if="scheduled.length" class="interruptions-page__section" aria-labelledby="interruptions-scheduled">
        <h2 id="interruptions-scheduled" class="interruptions-page__heading">Scheduled</h2>
        <InterruptionList :interruptions="scheduled" @clear="clearing = $event" @delete="deleting = $event" />
    </section>

    <section v-if="ended.length" class="interruptions-page__section" aria-labelledby="interruptions-ended">
        <h2 id="interruptions-ended" class="interruptions-page__heading">Ended</h2>
        <InterruptionList :interruptions="ended" ended @delete="deleting = $event" />
    </section>

    <section class="interruptions-page__section" aria-labelledby="interruptions-sources">
        <div class="interruptions-page__heading-row">
            <h2 id="interruptions-sources" class="interruptions-page__heading">Weather alerts</h2>
            <ButtonLink href="/weather-alert-sources/create" variant="secondary">Add weather alerts</ButtonLink>
        </div>
        <p class="interruptions-page__hint">Severe weather for a US place, from the National Weather Service. Checked every five minutes.</p>
        <p v-if="weatherError" class="interruptions-page__error" role="alert">{{ weatherError }}</p>
        <WeatherAlertSourceList
            v-if="weatherSources.length"
            :sources="weatherSources"
            :checking="checkingSource"
            @check="checkSource"
            @delete="deletingSource = $event"
        />
    </section>

    <section class="interruptions-page__section" aria-labelledby="interruptions-calendars">
        <div class="interruptions-page__heading-row">
            <h2 id="interruptions-calendars" class="interruptions-page__heading">Calendars</h2>
            <ButtonLink href="/calendar-sources/create" variant="secondary">Add a calendar</ButtonLink>
        </div>
        <p class="interruptions-page__hint">Events interrupt shortly before they start, from an ICS link. Read every five minutes.</p>
        <p v-if="calendarError" class="interruptions-page__error" role="alert">{{ calendarError }}</p>
        <CalendarSourceList
            v-if="calendarSources.length"
            :sources="calendarSources"
            :reading="readingCalendar"
            @read="readCalendar"
            @delete="deletingCalendar = $event"
        />
    </section>

    <ConfirmDialog
        :open="deletingCalendar !== null"
        :title="`Delete ${deletingCalendar?.name ?? 'this calendar'}?`"
        :processing="calendarForm.processing"
        @confirm="destroyCalendar"
        @close="deletingCalendar = null"
    >
        <p>Its events stop interrupting, including any showing now. You can restore it from Recently deleted for 30 days.</p>
    </ConfirmDialog>

    <ConfirmDialog
        :open="deletingSource !== null"
        :title="`Delete ${deletingSource?.name ?? 'these weather alerts'}?`"
        :processing="sourceForm.processing"
        @confirm="destroySource"
        @close="deletingSource = null"
    >
        <p>Its alerts stop showing, including any showing now. You can restore it from Recently deleted for 30 days.</p>
    </ConfirmDialog>

    <ConfirmDialog
        :open="clearing !== null"
        :title="`Clear ${clearing?.title ?? 'this'}?`"
        confirm-label="Clear"
        :processing="actionForm.processing"
        @confirm="clear"
        @close="clearing = null"
    >
        <p>It stops now, within about 30 seconds on the devices, and moves to Ended.</p>
    </ConfirmDialog>

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete ${deleting?.title ?? 'this'}?`"
        :processing="actionForm.processing"
        @confirm="destroy"
        @close="deleting = null"
    >
        <p>It's removed for good. A weather or calendar source may add it again if it's still current.</p>
    </ConfirmDialog>
</template>

<style scoped>
.interruptions-page__section {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
    margin-block-end: var(--spacing-lg);
}

.interruptions-page__heading {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-semibold);
}

.interruptions-page__heading-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-sm);
}

.interruptions-page__hint {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.interruptions-page__error {
    color: var(--color-danger);
    font-size: var(--font-size-sm);
}

.interruptions-page__empty {
    padding: var(--spacing-lg);
    border: var(--border-width) dashed var(--color-border-strong);
    border-radius: var(--border-radius-lg);
    color: var(--color-text-muted);
    text-align: center;
}
</style>
