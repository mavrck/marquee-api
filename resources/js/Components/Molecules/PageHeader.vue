<script lang="ts">
import { defineComponent } from 'vue';

/** A page's heading, optional description, and its main actions. */
export default defineComponent({
    name: 'PageHeader',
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
});
</script>

<template>
    <header class="page-header">
        <div class="page-header__text">
            <h1 class="page-header__title">{{ title }}</h1>
            <p v-if="description" class="page-header__description">{{ description }}</p>
        </div>
        <div v-if="$slots.actions" class="page-header__actions">
            <slot name="actions" />
        </div>
    </header>
</template>

<style scoped>
.page-header {
    display: flex;
    flex-wrap: wrap;
    align-items: end;
    justify-content: space-between;
    gap: var(--spacing-md);
}

.page-header__text {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2xs);
    min-inline-size: 0;
}

.page-header__title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
}

.page-header__description {
    /* A comfortable line length for a sentence or two. */
    max-inline-size: 70ch;
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.page-header__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-xs);
}
</style>
