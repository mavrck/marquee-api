<script lang="ts">
import { defineComponent } from 'vue';

export default defineComponent({
    name: 'AppInput',
    inheritAttrs: false,
    props: {
        modelValue: {
            type: String,
            default: '',
        },
        invalid: {
            type: Boolean,
            default: false,
        },
    },
    emits: {
        'update:modelValue': (value: string) => typeof value === 'string',
    },
    methods: {
        onInput(event: Event): void {
            this.$emit('update:modelValue', (event.target as HTMLInputElement).value);
        },
    },
});
</script>

<template>
    <input
        v-bind="$attrs"
        class="app-input"
        :class="{ 'app-input--invalid': invalid }"
        :value="modelValue"
        :aria-invalid="invalid || undefined"
        @input="onInput"
    />
</template>

<style scoped>
.app-input {
    width: 100%;
    padding: var(--spacing-xs) var(--spacing-sm);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius);
    background-color: var(--color-surface);
    color: var(--color-text);
    font: inherit;
    transition: border-color var(--transition-fast);
}

.app-input:hover {
    border-color: var(--color-text-muted);
}

.app-input--invalid {
    border-color: var(--color-error);
}
</style>
