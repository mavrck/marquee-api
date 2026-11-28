<script lang="ts">
import { defineComponent } from 'vue';

/**
 * A responsive grid of cards: one column on phones, two on tablets, three on wide
 * screens. Put an <li> per card in the default slot. Shows `emptyText` when `empty`.
 */
export default defineComponent({
    name: 'CardGrid',
    props: {
        empty: {
            type: Boolean,
            default: false,
        },
        emptyText: {
            type: String,
            default: '',
        },
    },
});
</script>

<template>
    <p v-if="empty" class="card-grid__empty">
        <slot name="empty">{{ emptyText }}</slot>
    </p>
    <ul v-else class="card-grid" role="list">
        <slot />
    </ul>
</template>

<style scoped>
.card-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: var(--spacing-md);
}

.card-grid__empty {
    padding: var(--spacing-lg);
    border: var(--border-width) dashed var(--color-border-strong);
    border-radius: var(--border-radius-lg);
    color: var(--color-text-muted);
    text-align: center;
    overflow-wrap: anywhere;
}

@media (min-width: 48rem) {
    .card-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 80rem) {
    .card-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
</style>
