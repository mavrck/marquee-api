<script lang="ts">
import { defineComponent } from 'vue';

export default defineComponent({
    name: 'AppCheckbox',
    inheritAttrs: false,
    props: {
        modelValue: {
            type: Boolean,
            default: false,
        },
        label: {
            type: String,
            required: true,
        },
    },
    emits: {
        'update:modelValue': (value: boolean) => typeof value === 'boolean',
    },
    methods: {
        onChange(event: Event): void {
            this.$emit('update:modelValue', (event.target as HTMLInputElement).checked);
        },
    },
});
</script>

<template>
    <label class="app-checkbox">
        <input
            v-bind="$attrs"
            type="checkbox"
            class="app-checkbox__input"
            :checked="modelValue"
            @change="onChange"
        />
        <span class="app-checkbox__label">{{ label }}</span>
    </label>
</template>

<style scoped>
.app-checkbox {
    display: inline-flex;
    align-items: center;
    gap: var(--spacing-xs);
    font-size: var(--font-size-sm);
    cursor: pointer;
}

.app-checkbox__input {
    width: 1rem;
    height: 1rem;
    margin: 0;
    accent-color: var(--color-primary);
}
</style>
