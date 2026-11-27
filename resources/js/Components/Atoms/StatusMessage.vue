<script lang="ts">
import { defineComponent } from 'vue';

export default defineComponent({
    name: 'StatusMessage',
});
</script>

<template>
    <p class="status-message" role="status">
        <slot />
    </p>
</template>

<style scoped>
.status-message {
    padding: var(--spacing-xs) var(--spacing-sm);
    border-radius: var(--border-radius);
    background-color: var(--color-success-surface);
    color: var(--color-success);
    font-size: var(--font-size-sm);
}
</style>
