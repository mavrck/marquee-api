<script lang="ts">
import { defineComponent } from 'vue';

/** Layout for the sign-in and password reset screens. */
export default defineComponent({
    name: 'GuestLayout',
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
            <p class="guest-layout__brand">
                <span class="guest-layout__mark" aria-hidden="true"></span>
                {{ appName }}
            </p>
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

.guest-layout__brand {
    display: inline-flex;
    align-items: center;
    gap: var(--spacing-xs);
    font-weight: var(--font-weight-semibold);
}

.guest-layout__mark {
    width: 0.75rem;
    height: 0.75rem;
    border-radius: var(--border-radius-sm);
    background-color: var(--color-accent);
}
</style>
