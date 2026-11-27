<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import type { CalendarSource } from '@/Types/models';
import { hostOf, listOf, timeAgo } from '@/Utils/formatting';

/** The user's calendars, with when each was last read. */
export default defineComponent({
    name: 'CalendarSourceList',
    components: { AppButton, Link },
    props: {
        sources: {
            type: Array as PropType<CalendarSource[]>,
            required: true,
        },
        reading: {
            type: String as PropType<string | null>,
            default: null,
        },
    },
    emits: {
        read: (source: CalendarSource) => Boolean(source),
        delete: (source: CalendarSource) => Boolean(source),
    },
    methods: {
        hostOf,
        timeAgo,
        target(source: CalendarSource): string {
            return source.all_screens ? 'All screens' : listOf(source.screens.map((screen) => screen.name));
        },
    },
});
</script>

<template>
    <ul class="calendar-source-list" role="list">
        <li v-for="source in sources" :key="source.id" class="calendar-source-list__item">
            <div class="calendar-source-list__info">
                <p class="calendar-source-list__name">{{ source.name }}</p>
                <p class="calendar-source-list__meta">
                    {{ hostOf(source.ics_url.replace(/^webcals?:/i, 'https:')) }} · {{ source.lead_minutes }} min notice · {{ target(source) }}
                </p>
                <p v-if="source.last_error" class="calendar-source-list__error">{{ source.last_error }}</p>
                <p v-else-if="source.last_checked_at" class="calendar-source-list__meta">Read {{ timeAgo(source.last_checked_at) }}</p>
            </div>
            <div class="calendar-source-list__actions">
                <AppButton variant="ghost" :disabled="reading === source.id" @click="$emit('read', source)">
                    {{ reading === source.id ? 'Reading…' : 'Read now' }}
                </AppButton>
                <Link :href="`/calendar-sources/${source.id}/edit`" class="calendar-source-list__action">Edit</Link>
                <AppButton variant="ghost" @click="$emit('delete', source)">Delete</AppButton>
            </div>
        </li>
    </ul>
</template>

<style scoped>
.calendar-source-list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.calendar-source-list__item {
    display: flex;
    flex-wrap: wrap;
    align-items: start;
    justify-content: space-between;
    gap: var(--spacing-sm);
    padding: var(--spacing-sm) var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.calendar-source-list__info {
    flex: 1;
    min-inline-size: 12rem;
}

.calendar-source-list__name {
    font-weight: var(--font-weight-medium);
}

.calendar-source-list__meta {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

.calendar-source-list__error {
    color: var(--color-danger);
    font-size: var(--font-size-xs);
}

.calendar-source-list__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--spacing-2xs);
}

.calendar-source-list__action {
    padding: var(--spacing-xs) var(--spacing-sm);
    font-size: var(--font-size-sm);
}
</style>
