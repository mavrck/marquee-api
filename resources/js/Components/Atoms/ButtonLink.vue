<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';

/** A link that looks like a button, for navigation actions such as "Add News Source". */
export default defineComponent({
    name: 'ButtonLink',
    components: { Link },
    props: {
        href: {
            type: String,
            required: true,
        },
        variant: {
            type: String as PropType<'primary' | 'secondary'>,
            default: 'primary',
        },
    },
});
</script>

<template>
    <Link :href="href" class="button-link" :class="`button-link--${variant}`">
        <slot />
    </Link>
</template>

<style scoped>
.button-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: var(--spacing-xs);
    min-block-size: var(--tap-target);
    padding: var(--spacing-xs) var(--spacing-md);
    border: var(--border-width) solid transparent;
    border-radius: var(--border-radius);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
    line-height: var(--line-height-tight);
    text-decoration: none;
    white-space: nowrap;
    transition: background-color var(--transition-fast), border-color var(--transition-fast);
}

.button-link--primary {
    background-color: var(--color-primary);
    color: var(--color-text-inverse);

    &:hover {
        background-color: var(--color-primary-hover);
    }
}

.button-link--secondary {
    border-color: var(--color-border-strong);
    background-color: var(--color-surface);
    color: var(--color-text);

    &:hover {
        border-color: var(--color-text-muted);
    }
}
</style>
