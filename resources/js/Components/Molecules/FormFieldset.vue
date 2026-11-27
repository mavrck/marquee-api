<script lang="ts">
import { defineComponent } from 'vue';

/** A titled group of related fields, using <fieldset> and <legend>. */
export default defineComponent({
    name: 'FormFieldset',
    props: {
        legend: {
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
    <fieldset class="form-fieldset">
        <legend class="form-fieldset__legend">{{ legend }}</legend>
        <p v-if="description" class="form-fieldset__description">{{ description }}</p>
        <div class="form-fieldset__body">
            <slot />
        </div>
    </fieldset>
</template>

<style scoped>
.form-fieldset {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
    min-inline-size: 0;
    margin: 0;
    padding: var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.form-fieldset__legend {
    padding-inline: var(--spacing-2xs);
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-semibold);
}

.form-fieldset__description {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.form-fieldset__body {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

@media (min-width: 48rem) {
    .form-fieldset {
        padding: var(--spacing-lg);
    }
}
</style>
