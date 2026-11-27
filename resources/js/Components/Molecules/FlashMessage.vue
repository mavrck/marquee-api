<script lang="ts">
import { defineComponent } from 'vue';

/** The app's confirmation after an action ("Added …"), shown once at the top of a page. */
export default defineComponent({
    name: 'FlashMessage',
    data() {
        return {
            dismissed: false,
        };
    },
    computed: {
        message(): string | null {
            return this.$page.props.flash.success;
        },
    },
    watch: {
        message(): void {
            this.dismissed = false;
        },
    },
});
</script>

<template>
    <div v-if="message && !dismissed" class="flash-message" role="status">
        <p class="flash-message__text">{{ message }}</p>
        <button type="button" class="flash-message__dismiss" aria-label="Dismiss" @click="dismissed = true">
            <span aria-hidden="true">×</span>
        </button>
    </div>
</template>

<style scoped>
.flash-message {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-sm);
    padding-inline: var(--spacing-md) var(--spacing-2xs);
    padding-block: var(--spacing-2xs);
    border-radius: var(--border-radius);
    background-color: var(--color-success-surface);
    color: var(--color-success);
    font-size: var(--font-size-sm);
}

.flash-message__dismiss {
    display: grid;
    place-items: center;
    inline-size: var(--tap-target);
    block-size: var(--tap-target);
    border: 0;
    border-radius: var(--border-radius);
    background: none;
    font-size: var(--font-size-lg);
    cursor: pointer;

    &:hover {
        background-color: color-mix(in oklch, var(--color-success-surface), black 6%);
    }
}
</style>
