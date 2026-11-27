<script lang="ts">
import { defineComponent } from 'vue';

export default defineComponent({
    name: 'ColorSwatch',
    props: {
        color: {
            type: String,
            required: true,
        },
    },
});
</script>

<template>
    <span class="color-swatch" :style="{ '--color-swatch-color': color }" role="img" :aria-label="`Color ${color}`"></span>
</template>

<style scoped>
.color-swatch {
    display: inline-block;
    flex-shrink: 0;
    inline-size: 1rem;
    block-size: 1rem;
    border-radius: var(--border-radius-sm);
    background-color: var(--color-swatch-color);
    box-shadow: inset 0 0 0 1px oklch(0% 0 0 / 12%);
}
</style>
