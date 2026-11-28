<script lang="ts">
import { defineComponent } from 'vue';
import wordmarkUrl from '../../../images/brand/marquee-light.svg';

/** Layout for the sign-in and password reset screens. */
export default defineComponent({
    name: 'GuestLayout',
    data() {
        return { wordmarkUrl };
    },
    computed: {
        appName(): string {
            return this.$page.props.name;
        },
    },
});
</script>

<template>
    <div class="guest-layout">
        <main class="guest-layout__panel">
            <img :src="wordmarkUrl" class="guest-layout__wordmark" :alt="appName" />
            <slot />
        </main>
    </div>
</template>

<style scoped>
.guest-layout {
    display: grid;
    place-items: center;
    min-height: 100vh;
    padding: var(--spacing-lg);
}

.guest-layout__panel {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
    width: 100%;
    max-width: var(--layout-narrow-width);
    padding: var(--spacing-xl);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
    box-shadow: var(--shadow-md);
}

.guest-layout__wordmark {
    inline-size: min(100%, 15rem);
    block-size: auto;
    align-self: center;
}
</style>
