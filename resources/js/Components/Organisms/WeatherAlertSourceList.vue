<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import type { WeatherAlertSource } from '@/Types/models';
import { listOf, timeAgo } from '@/Utils/formatting';

/** The user's weather alert sources, with when each was last checked. */
export default defineComponent({
    name: 'WeatherAlertSourceList',
    components: { AppButton, Link },
    props: {
        sources: {
            type: Array as PropType<WeatherAlertSource[]>,
            required: true,
        },
        checking: {
            type: String as PropType<string | null>,
            default: null,
        },
    },
    emits: {
        check: (source: WeatherAlertSource) => Boolean(source),
        delete: (source: WeatherAlertSource) => Boolean(source),
    },
    methods: {
        timeAgo,
        target(source: WeatherAlertSource): string {
            return source.all_screens ? 'All screens' : listOf(source.screens.map((screen) => screen.name));
        },
        level(source: WeatherAlertSource): string {
            return source.alert_level === 'all' ? 'All alerts' : 'Warnings only';
        },
    },
});
</script>

<template>
    <ul class="weather-alert-source-list" role="list">
        <li v-for="source in sources" :key="source.id" class="weather-alert-source-list__item">
            <div class="weather-alert-source-list__info">
                <p class="weather-alert-source-list__name">{{ source.name }}</p>
                <p class="weather-alert-source-list__meta">{{ source.location_name }} · {{ level(source) }} · {{ target(source) }}</p>
                <p v-if="source.last_error" class="weather-alert-source-list__error">{{ source.last_error }}</p>
                <p v-else-if="source.last_checked_at" class="weather-alert-source-list__meta">Checked {{ timeAgo(source.last_checked_at) }}</p>
            </div>
            <div class="weather-alert-source-list__actions">
                <AppButton variant="ghost" :disabled="checking === source.id" @click="$emit('check', source)">
                    {{ checking === source.id ? 'Checking…' : 'Check now' }}
                </AppButton>
                <Link :href="`/weather-alert-sources/${source.id}/edit`" class="weather-alert-source-list__action">Edit</Link>
                <AppButton variant="ghost" @click="$emit('delete', source)">Delete</AppButton>
            </div>
        </li>
    </ul>
</template>

<style scoped>
.weather-alert-source-list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.weather-alert-source-list__item {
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

.weather-alert-source-list__info {
    flex: 1;
    min-inline-size: 12rem;
}

.weather-alert-source-list__name {
    font-weight: var(--font-weight-medium);
}

.weather-alert-source-list__meta {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

.weather-alert-source-list__error {
    color: var(--color-danger);
    font-size: var(--font-size-xs);
}

.weather-alert-source-list__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--spacing-2xs);
}

.weather-alert-source-list__action {
    padding: var(--spacing-xs) var(--spacing-sm);
    font-size: var(--font-size-sm);
}
</style>
