<script lang="ts">
import { defineComponent } from 'vue';

/**
 * A converted logo magnified with sharp pixels, close to how the LED matrix shows it.
 * Small is 1 CSS pixel per LED, large is 3.
 */
export default defineComponent({
    name: 'LedLogo',
    props: {
        src: {
            type: String,
            required: true,
        },
        alt: {
            type: String,
            required: true,
        },
        width: {
            type: Number,
            default: 40,
        },
        height: {
            type: Number,
            default: 40,
        },
        size: {
            type: String as () => 'small' | 'large',
            default: 'small',
        },
    },
});
</script>

<template>
    <img
        :src="src"
        :alt="alt"
        :width="width"
        :height="height"
        :style="{ '--led-logo-width': width, '--led-logo-height': height }"
        class="led-logo"
        :class="`led-logo--${size}`"
        loading="lazy"
    />
</template>

<style scoped>
.led-logo {
    flex-shrink: 0;
    border-radius: var(--border-radius-sm);
    background-color: black;
    image-rendering: pixelated;
}

.led-logo--small {
    inline-size: calc(var(--led-logo-width) * 1px);
    block-size: calc(var(--led-logo-height) * 1px);
}

.led-logo--large {
    inline-size: calc(var(--led-logo-width) * 3px);
    block-size: calc(var(--led-logo-height) * 3px);
}
</style>
