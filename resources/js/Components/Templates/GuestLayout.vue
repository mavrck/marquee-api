<script lang="ts">
import { defineComponent } from 'vue';
import wordmarkUrl from '../../../images/brand/marquee-light.svg';
import wordmarkDarkUrl from '../../../images/brand/marquee-transparent-white.svg';

/** Layout for the sign-in and password reset screens. */
export default defineComponent({
    name: 'GuestLayout',
    data() {
        return { wordmarkUrl, wordmarkDarkUrl };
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
            <picture class="guest-layout__wordmark">
                <source :srcset="wordmarkDarkUrl" media="(prefers-color-scheme: dark)" />
                <img :src="wordmarkUrl" :alt="appName" />
            </picture>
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
    display: block;
    inline-size: min(100%, 15rem);
    align-self: center;

    & img {
        display: block;
        inline-size: 100%;
        block-size: auto;
    }
}
</style>
