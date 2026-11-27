<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ColorSwatch from '@/Components/Atoms/ColorSwatch.vue';
import type { Interruption } from '@/Types/models';
import { listOf, shortDateTime } from '@/Utils/formatting';

const SOURCE_LABELS: Record<Interruption['source'], string> = {
    manual: 'Message',
    weather: 'Weather alert',
    calendar: 'Calendar',
};

/**
 * Interruptions as rows. Messages can be edited; any that haven't ended can be cleared.
 */
export default defineComponent({
    name: 'InterruptionList',
    components: { AppButton, ColorSwatch, Link },
    props: {
        interruptions: {
            type: Array as PropType<Interruption[]>,
            required: true,
        },
        ended: {
            type: Boolean,
            default: false,
        },
    },
    emits: {
        clear: (interruption: Interruption) => Boolean(interruption),
        delete: (interruption: Interruption) => Boolean(interruption),
    },
    methods: {
        shortDateTime,
        sourceLabel(interruption: Interruption): string {
            return SOURCE_LABELS[interruption.source];
        },
        target(interruption: Interruption): string {
            return interruption.all_screens ? 'All screens' : listOf(interruption.screens.map((screen) => screen.name));
        },
    },
});
</script>

<template>
    <ul class="interruption-list" role="list">
        <li v-for="interruption in interruptions" :key="interruption.id" class="interruption-list__item">
            <ColorSwatch :color="interruption.color" />
            <div class="interruption-list__info">
                <p class="interruption-list__title">{{ interruption.title }}</p>
                <p v-if="interruption.message" class="interruption-list__message">{{ interruption.message }}</p>
                <p class="interruption-list__meta">
                    {{ sourceLabel(interruption) }} · {{ target(interruption) }} ·
                    {{ shortDateTime(interruption.starts_at) }} to {{ shortDateTime(interruption.expires_at) }}
                </p>
            </div>
            <div class="interruption-list__actions">
                <Link v-if="interruption.source === 'manual' && !ended" :href="`/interruptions/${interruption.id}/edit`" class="interruption-list__action">
                    Edit
                </Link>
                <AppButton v-if="!ended" variant="ghost" @click="$emit('clear', interruption)">Clear</AppButton>
                <AppButton variant="ghost" @click="$emit('delete', interruption)">Delete</AppButton>
            </div>
        </li>
    </ul>
</template>

<style scoped>
.interruption-list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
    container-type: inline-size;
}

.interruption-list__item {
    display: flex;
    flex-wrap: wrap;
    align-items: start;
    gap: var(--spacing-sm);
    padding: var(--spacing-sm) var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.interruption-list__info {
    flex: 1;
    min-inline-size: 12rem;
}

.interruption-list__title {
    font-weight: var(--font-weight-medium);
    overflow-wrap: anywhere;
}

.interruption-list__message {
    font-size: var(--font-size-sm);
    overflow-wrap: anywhere;
}

.interruption-list__meta {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

.interruption-list__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--spacing-2xs);
}

.interruption-list__action {
    padding: var(--spacing-xs) var(--spacing-sm);
    font-size: var(--font-size-sm);
}
</style>
