<script lang="ts">
import { defineComponent } from 'vue';
import FlashMessage from '@/Components/Molecules/FlashMessage.vue';
import AppHeader from '@/Components/Organisms/AppHeader.vue';

/** Layout for signed-in pages. */
export default defineComponent({
    name: 'AppLayout',
    components: { AppHeader, FlashMessage },
});
</script>

<template>
    <div class="app-layout">
        <AppHeader />
        <main class="app-layout__main">
            <FlashMessage />
            <slot />
        </main>
    </div>
</template>

<style scoped>
.app-layout {
    min-block-size: 100dvh;
}

.app-layout__main {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
    max-inline-size: var(--layout-max-width);
    margin-inline: auto;
    padding: var(--spacing-lg) var(--spacing-gutter) var(--spacing-2xl);
}

@media (min-width: 48rem) {
    .app-layout__main {
        padding-block-start: var(--spacing-xl);
    }
}
</style>
