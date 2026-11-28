<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';

/**
 * A card for one thing in a list (a screen, playlist, slide, news source). The whole
 * card opens it: the title is the real link, stretched over the card, so keyboards and
 * screen readers still see a single link. Edit and Delete sit in the footer, above it.
 *
 * Slots: `badge` (above the title), `lead` (beside the title, such as a logo), the
 * default slot for details, and `actions` for extra footer buttons.
 */
export default defineComponent({
    name: 'ResourceCard',
    components: { AppButton, Link },
    props: {
        title: {
            type: String,
            required: true,
        },
        href: {
            type: String,
            required: true,
        },
        /** Unique on the page, for the card's accessible name. */
        id: {
            type: String,
            required: true,
        },
        deletable: {
            type: Boolean,
            default: true,
        },
        /** Why it can't be deleted right now, if it can't: Delete is shown disabled with this as its tooltip. */
        deleteBlockedReason: {
            type: String as PropType<string | null>,
            default: null,
        },
    },
    emits: {
        delete: () => true,
    },
});
</script>

<template>
    <article class="resource-card" :aria-labelledby="`${id}-title`">
        <div v-if="$slots.badge" class="resource-card__badge">
            <slot name="badge" />
        </div>
        <header class="resource-card__header">
            <slot name="lead" />
            <h2 :id="`${id}-title`" class="resource-card__title">
                <Link :href="href" class="resource-card__link">{{ title }}</Link>
            </h2>
        </header>
        <div class="resource-card__body">
            <slot />
        </div>
        <footer class="resource-card__actions">
            <Link :href="href" class="resource-card__action" :aria-label="`Edit ${title}`">Edit</Link>
            <slot name="actions" />
            <AppButton
                v-if="deletable"
                variant="ghost"
                :disabled="deleteBlockedReason !== null"
                :title="deleteBlockedReason ?? undefined"
                :aria-label="`Delete ${title}`"
                @click="$emit('delete')"
            >
                Delete
            </AppButton>
        </footer>
    </article>
</template>

<style scoped>
.resource-card {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
    block-size: 100%;
    padding: var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
    transition:
        border-color var(--transition-fast),
        box-shadow var(--transition-fast);

    &:hover {
        border-color: var(--color-border-strong);
        box-shadow: var(--shadow-md);
    }

    /* The title link has focus: outline the whole card it covers. */
    &:has(.resource-card__link:focus-visible) {
        outline: 2px solid var(--color-focus);
        outline-offset: 2px;
    }
}

.resource-card__badge {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-2xs);
}

.resource-card__header {
    display: flex;
    align-items: center;
    gap: var(--spacing-xs);
    min-inline-size: 0;
}

.resource-card__title {
    min-inline-size: 0;
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-semibold);
    overflow-wrap: anywhere;
}

.resource-card__link {
    text-decoration: none;

    /* Stretch the link over the whole card. */
    &::after {
        position: absolute;
        inset: 0;
        border-radius: inherit;
        content: '';
    }

    &:focus-visible {
        outline: none;
    }
}

.resource-card:hover .resource-card__link {
    color: var(--color-accent-text);
}

.resource-card__body {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2xs);
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

/* Above the stretched link, so the buttons stay clickable. */
.resource-card__actions {
    position: relative;
    z-index: 1;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--spacing-2xs);
    margin-block-start: auto;
    /* Line the first button's text up with the card's text. */
    margin-inline-start: calc(-1 * var(--spacing-md));
    padding-block-start: var(--spacing-xs);
}

.resource-card__action {
    display: inline-flex;
    align-items: center;
    min-block-size: var(--tap-target);
    padding-inline: var(--spacing-md);
    border-radius: var(--border-radius);
    color: var(--color-text);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
    text-decoration: none;

    &:hover {
        background-color: var(--color-surface-sunken);
    }
}
</style>
