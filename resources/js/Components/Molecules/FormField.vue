<script lang="ts">
import { defineComponent } from 'vue';

/**
 * A label, a control and its validation message. The control goes in the default
 * slot, which receives the ids and state to bind:
 *
 *   <FormField id="email" label="Email" :error="form.errors.email" v-slot="field">
 *       <AppInput :id="field.id" :invalid="field.invalid" :aria-describedby="field.describedBy" />
 *   </FormField>
 */
export default defineComponent({
    name: 'FormField',
    props: {
        id: {
            type: String,
            required: true,
        },
        label: {
            type: String,
            required: true,
        },
        error: {
            type: String,
            default: '',
        },
    },
    computed: {
        errorId(): string {
            return `${this.id}-error`;
        },
    },
});
</script>

<template>
    <div class="form-field">
        <label :for="id" class="form-field__label">{{ label }}</label>
        <slot :id="id" :invalid="Boolean(error)" :describedBy="error ? errorId : undefined" />
        <p v-if="error" :id="errorId" class="form-field__error" role="alert">{{ error }}</p>
    </div>
</template>

<style scoped>
.form-field {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2xs);
}

.form-field__label {
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
}

.form-field__error {
    color: var(--color-error);
    font-size: var(--font-size-sm);
}
</style>
