<script lang="ts">
import { defineComponent, type PropType } from 'vue';

export default defineComponent({
    name: 'AppButton',
    props: {
        type: {
            type: String as PropType<'button' | 'submit' | 'reset'>,
            default: 'button',
        },
        variant: {
            type: String as PropType<'primary' | 'secondary' | 'ghost' | 'danger'>,
            default: 'primary',
        },
        disabled: {
            type: Boolean,
            default: false,
        },
        block: {
            type: Boolean,
            default: false,
        },
    },
});
</script>

<template>
    <button
        :type="type"
        class="app-button"
        :class="[`app-button--${variant}`, { 'app-button--block': block }]"
        :disabled="disabled"
    >
        <slot />
    </button>
</template>

<style scoped>
.app-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: var(--spacing-xs);
    min-block-size: var(--tap-target);
    padding: var(--spacing-xs) var(--spacing-md);
    border: var(--border-width) solid transparent;
    border-radius: var(--border-radius);
    font: inherit;
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
    line-height: var(--line-height-tight);
    cursor: pointer;
    transition:
        background-color var(--transition-fast),
        border-color var(--transition-fast);
}

.app-button:disabled {
    opacity: 0.55;
    cursor: not-allowed;
}

.app-button--primary {
    background-color: var(--color-primary);
    color: var(--color-text-inverse);
}

.app-button--primary:not(:disabled):hover {
    background-color: var(--color-primary-hover);
}

.app-button--secondary {
    background-color: var(--color-surface);
    border-color: var(--color-border);
    color: var(--color-text);
}

.app-button--secondary:not(:disabled):hover {
    border-color: var(--color-text-muted);
}

.app-button--ghost {
    background-color: transparent;
    color: var(--color-text-muted);
}

.app-button--ghost:not(:disabled):hover {
    color: var(--color-text);
}

.app-button--danger {
    background-color: var(--color-danger);
    color: var(--color-text-inverse);
}

.app-button--danger:not(:disabled):hover {
    background-color: color-mix(in oklch, var(--color-danger), black 15%);
}

.app-button--block {
    width: 100%;
    padding-block: var(--spacing-sm);
}
</style>
