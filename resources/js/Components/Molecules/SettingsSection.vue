<script lang="ts">
import { defineComponent } from 'vue';

/** A titled card for one group of settings. */
export default defineComponent({
    name: 'SettingsSection',
    props: {
        title: {
            type: String,
            required: true,
        },
        description: {
            type: String,
            default: '',
        },
    },
    computed: {
        headingId(): string {
            return `settings-${this.title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;
        },
    },
});
</script>

<template>
    <section class="settings-section" :aria-labelledby="headingId">
        <header class="settings-section__header">
            <h2 :id="headingId" class="settings-section__title">{{ title }}</h2>
            <p v-if="description" class="settings-section__description">{{ description }}</p>
        </header>
        <div class="settings-section__body">
            <slot />
        </div>
    </section>
</template>

<style scoped>
.settings-section {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-lg);
    padding: var(--spacing-lg);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

@media (min-width: 48rem) {
    .settings-section {
        grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
        gap: var(--spacing-xl);
    }
}

.settings-section__header {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2xs);
}

.settings-section__title {
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-semibold);
}

.settings-section__description {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}
</style>
