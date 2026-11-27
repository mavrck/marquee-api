<script lang="ts">
import { Link } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppDialog from '@/Components/Organisms/AppDialog.vue';
import type { PlaylistSlideOption } from '@/Types/models';

/**
 * Choose a slide to add to a playlist. Slides that a screen using the playlist can't
 * show are listed but disabled, with the reason.
 */
export default defineComponent({
    name: 'SlidePickerDialog',
    components: { AppDialog, Link },
    props: {
        open: {
            type: Boolean,
            required: true,
        },
        slides: {
            type: Array as PropType<PlaylistSlideOption[]>,
            required: true,
        },
    },
    emits: {
        pick: (slideId: string) => slideId !== '',
        close: () => true,
    },
});
</script>

<template>
    <AppDialog :open="open" title="Add a slide" @close="$emit('close')">
        <p v-if="slides.length === 0">
            You don't have any slides yet. <Link href="/slides/create">Create a slide</Link> first.
        </p>
        <ul v-else class="slide-picker" role="list">
            <li v-for="slide in slides" :key="slide.id">
                <button
                    type="button"
                    class="slide-picker__option"
                    :disabled="slide.unavailable_reason !== null"
                    :aria-describedby="`${slide.id}-picker-detail`"
                    @click="$emit('pick', slide.id)"
                >
                    <span class="slide-picker__name">{{ slide.name }}</span>
                    <span :id="`${slide.id}-picker-detail`" class="slide-picker__detail">
                        {{ slide.unavailable_reason ?? `${slide.template_name} · ${slide.summary}` }}
                    </span>
                </button>
            </li>
        </ul>
    </AppDialog>
</template>

<style scoped>
.slide-picker {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.slide-picker__option {
    display: flex;
    flex-direction: column;
    gap: 0.125rem;
    inline-size: 100%;
    min-block-size: var(--tap-target);
    padding: var(--spacing-sm);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius);
    background-color: var(--color-surface);
    color: var(--color-text);
    text-align: start;
    cursor: pointer;
    transition: border-color var(--transition-fast), background-color var(--transition-fast);

    &:hover:not(:disabled) {
        border-color: var(--color-border-strong);
        background-color: var(--color-surface-sunken);
    }

    &:disabled {
        cursor: not-allowed;
        opacity: 0.6;
    }
}

.slide-picker__name {
    font-weight: var(--font-weight-medium);
}

.slide-picker__detail {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}
</style>
