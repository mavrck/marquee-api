<script lang="ts">
import { defineComponent } from 'vue';

let dialogCount = 0;

/**
 * A modal built on the native <dialog> element: the browser handles the top layer,
 * focus trapping, Escape to close, and making the rest of the page inert.
 * Clicking the backdrop closes it too (`closedby="any"`, with a click fallback for
 * browsers that don't support that attribute yet).
 *
 *   <AppDialog :open="confirming" title="Delete feed?" @close="confirming = false">
 *       …
 *       <template #actions>…</template>
 *   </AppDialog>
 */
export default defineComponent({
    name: 'AppDialog',
    props: {
        open: {
            type: Boolean,
            required: true,
        },
        title: {
            type: String,
            required: true,
        },
    },
    emits: {
        close: () => true,
    },
    data() {
        dialogCount += 1;

        return {
            titleId: `app-dialog-title-${dialogCount}`,
        };
    },
    watch: {
        open(isOpen: boolean): void {
            this.sync(isOpen);
        },
    },
    mounted(): void {
        this.sync(this.open);
    },
    methods: {
        element(): HTMLDialogElement {
            return this.$refs.dialog as HTMLDialogElement;
        },
        sync(isOpen: boolean): void {
            const dialog = this.element();

            if (isOpen && !dialog.open) {
                dialog.showModal();
            } else if (!isOpen && dialog.open) {
                dialog.close();
            }
        },
        close(): void {
            this.element().close();
        },
        onClick(event: MouseEvent): void {
            // A click on the <dialog> itself (not its panel) is a click on the backdrop.
            if (event.target === this.element()) {
                this.close();
            }
        },
    },
});
</script>

<template>
    <dialog
        ref="dialog"
        class="app-dialog"
        :aria-labelledby="titleId"
        closedby="any"
        @close="$emit('close')"
        @click="onClick"
    >
        <div class="app-dialog__panel">
            <header class="app-dialog__header">
                <h2 :id="titleId" class="app-dialog__title">{{ title }}</h2>
                <button type="button" class="app-dialog__close" aria-label="Close" @click="close">
                    <span aria-hidden="true">×</span>
                </button>
            </header>
            <div class="app-dialog__body">
                <slot />
            </div>
            <footer v-if="$slots.actions" class="app-dialog__actions">
                <slot name="actions" />
            </footer>
        </div>
    </dialog>
</template>

<style scoped>
.app-dialog {
    /* Centered in the viewport (the reset's margin: 0 would undo the browser's). */
    margin: auto;
    inline-size: min(100% - 2 * var(--spacing-gutter), 32rem);
    max-block-size: min(100dvh - 2 * var(--spacing-gutter), 40rem);
    padding: 0;
    border: 0;
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
    color: var(--color-text);
    box-shadow: var(--shadow-lg);

    &[open] {
        animation: app-dialog-in var(--transition-base);
    }
}

.app-dialog__panel {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
    padding: var(--spacing-lg);
}

.app-dialog__header {
    display: flex;
    align-items: start;
    justify-content: space-between;
    gap: var(--spacing-sm);
}

.app-dialog__title {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-semibold);
}

.app-dialog__close {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    inline-size: var(--tap-target);
    block-size: var(--tap-target);
    margin: calc(-1 * var(--spacing-xs));
    border: 0;
    border-radius: var(--border-radius);
    background: none;
    color: var(--color-text-muted);
    font-size: var(--font-size-xl);
    cursor: pointer;

    &:hover {
        background-color: var(--color-surface-sunken);
        color: var(--color-text);
    }
}

.app-dialog__body {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.app-dialog__actions {
    display: flex;
    flex-wrap: wrap-reverse;
    justify-content: flex-end;
    gap: var(--spacing-xs);
}

@keyframes app-dialog-in {
    from {
        opacity: 0;
        transform: translateY(0.5rem);
    }
}
</style>
