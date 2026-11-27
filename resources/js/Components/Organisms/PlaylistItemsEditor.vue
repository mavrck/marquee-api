<script lang="ts">
import Sortable from 'sortablejs';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import type { PlaylistItemInput, PlaylistSlideOption } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';
import { clockDuration } from '@/Utils/formatting';

/**
 * The ordered list of a playlist's slides. Reorder by dragging the handle (mouse or
 * touch, via SortableJS) or with the Up/Down buttons (keyboard); moves are announced
 * to screen readers. Durations are edited in place on the parent form's items.
 */
export default defineComponent({
    name: 'PlaylistItemsEditor',
    components: { AppButton },
    props: {
        items: {
            type: Array as PropType<PlaylistItemInput[]>,
            required: true,
        },
        slides: {
            type: Array as PropType<PlaylistSlideOption[]>,
            required: true,
        },
        errors: {
            type: Object as PropType<Partial<Record<string, string>>>,
            required: true,
        },
        durationLimits: {
            type: Object as PropType<{ min: number; max: number }>,
            required: true,
        },
    },
    emits: {
        move: (from: number, to: number) => from >= 0 && to >= 0,
        remove: (index: number) => index >= 0,
    },
    data() {
        return {
            announcement: '',
            sortable: null as Sortable | null,
        };
    },
    computed: {
        slidesById(): Record<string, PlaylistSlideOption> {
            return Object.fromEntries(this.slides.map((slide) => [slide.id, slide]));
        },
    },
    mounted(): void {
        this.sortable = Sortable.create(this.$refs.list as HTMLElement, {
            handle: '.playlist-items__handle',
            animation: 150,
            ghostClass: 'playlist-items__item--ghost',
            onEnd: (event) => {
                const { oldIndex, newIndex, item, from } = event;

                if (oldIndex === undefined || newIndex === undefined || oldIndex === newIndex) {
                    return;
                }

                // Put the element back where Vue rendered it; Vue then re-renders the
                // list from the reordered data. (Vue owns the DOM, not SortableJS.)
                from.removeChild(item);
                from.insertBefore(item, from.children[oldIndex] ?? null);

                this.move(oldIndex, newIndex);
            },
        });
    },
    beforeUnmount(): void {
        this.sortable?.destroy();
    },
    methods: {
        clockDuration,
        slideName(item: PlaylistItemInput): string {
            return this.slidesById[item.slide_id]?.name ?? 'Unknown slide';
        },
        err(index: number, field: string): string[] {
            return errorsFor(this.errors, `items.${index}.${field}`);
        },
        move(from: number, to: number): void {
            const name = this.slideName(this.items[from]);

            this.$emit('move', from, to);
            this.announcement = `Moved ${name} to position ${to + 1} of ${this.items.length}.`;
        },
        /** Keyboard move: keeps focus on the moved row's button so repeated presses work. */
        async step(index: number, direction: -1 | 1): Promise<void> {
            const target = index + direction;

            if (target < 0 || target >= this.items.length) {
                return;
            }

            const key = this.items[index].key;
            this.move(index, target);
            await this.$nextTick();

            const atEdge = target === 0 || target === this.items.length - 1;
            const preferred = direction === -1 ? 'up' : 'down';
            const fallback = direction === -1 ? 'down' : 'up';
            const selector = `[data-move="${key}-${atEdge ? fallback : preferred}"]`;

            (this.$el.querySelector(selector) as HTMLElement | null)?.focus();
        },
        remove(index: number): void {
            const name = this.slideName(this.items[index]);

            this.$emit('remove', index);
            this.announcement = `Removed ${name}.`;
        },
    },
});
</script>

<template>
    <div class="playlist-items">
        <ol ref="list" class="playlist-items__list" role="list">
            <li v-for="(item, index) in items" :key="item.key" class="playlist-items__item">
                <span class="playlist-items__handle" aria-hidden="true" title="Drag to reorder">⠿</span>
                <span class="playlist-items__position" aria-hidden="true">{{ index + 1 }}</span>

                <div class="playlist-items__slide">
                    <p class="playlist-items__name">{{ slideName(item) }}</p>
                    <p v-if="slidesById[item.slide_id]" class="playlist-items__summary">
                        {{ slidesById[item.slide_id].template_name }} · {{ slidesById[item.slide_id].summary }}
                    </p>
                    <p v-for="message in err(index, 'slide_id')" :key="message" class="playlist-items__error" role="alert">
                        {{ message }}
                    </p>
                </div>

                <div class="playlist-items__duration">
                    <FormKit
                        v-model="item.duration_s"
                        type="number"
                        number="integer"
                        :name="`duration_${item.key}`"
                        :label="`Seconds for ${slideName(item)}`"
                        :min="durationLimits.min"
                        :max="durationLimits.max"
                        :validation="`required|between:${durationLimits.min},${durationLimits.max}`"
                        validation-label="Duration"
                        :errors="err(index, 'duration_s')"
                        :sections-schema="{ label: { attrs: { class: 'formkit-label visually-hidden' } } }"
                    />
                    <span class="playlist-items__clock" aria-hidden="true">{{ clockDuration(item.duration_s || 0) }}</span>
                </div>

                <div class="playlist-items__actions">
                    <AppButton
                        variant="ghost"
                        :data-move="`${item.key}-up`"
                        :disabled="index === 0"
                        :aria-label="`Move ${slideName(item)} up`"
                        @click="step(index, -1)"
                    >
                        <span aria-hidden="true">↑</span>
                    </AppButton>
                    <AppButton
                        variant="ghost"
                        :data-move="`${item.key}-down`"
                        :disabled="index === items.length - 1"
                        :aria-label="`Move ${slideName(item)} down`"
                        @click="step(index, 1)"
                    >
                        <span aria-hidden="true">↓</span>
                    </AppButton>
                    <AppButton variant="ghost" :aria-label="`Remove ${slideName(item)}`" @click="remove(index)">
                        <span aria-hidden="true">✕</span>
                    </AppButton>
                </div>
            </li>
        </ol>

        <p class="visually-hidden" aria-live="polite">{{ announcement }}</p>
    </div>
</template>

<style scoped>
.playlist-items__list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

/*
 * Phones: handle, number and slide on the first row; duration and buttons below.
 * From 48rem: everything on one row.
 */
.playlist-items__item {
    display: grid;
    /* Fixed widths for the handle and number, so the second row can't stretch them. */
    grid-template-columns: var(--spacing-xl) 1.5rem minmax(0, 1fr) auto;
    grid-template-areas:
        'handle position slide slide'
        'duration duration duration actions';
    align-items: center;
    gap: var(--spacing-xs) var(--spacing-sm);
    padding: var(--spacing-sm);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.playlist-items__item--ghost {
    border-style: dashed;
    opacity: 0.5;
}

.playlist-items__handle {
    grid-area: handle;
    display: grid;
    place-items: center;
    inline-size: var(--spacing-xl);
    block-size: var(--tap-target);
    border-radius: var(--border-radius);
    color: var(--color-text-muted);
    font-size: var(--font-size-lg);
    cursor: grab;
    touch-action: none;
    user-select: none;

    &:hover {
        background-color: var(--color-surface-sunken);
        color: var(--color-text);
    }

    &:active {
        cursor: grabbing;
    }
}

.playlist-items__position {
    grid-area: position;
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
    font-variant-numeric: tabular-nums;
    text-align: end;
}

.playlist-items__slide {
    grid-area: slide;
    min-inline-size: 0;
}

.playlist-items__name {
    font-weight: var(--font-weight-medium);
    overflow-wrap: anywhere;
}

.playlist-items__summary {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

.playlist-items__error {
    color: var(--color-error);
    font-size: var(--font-size-sm);
}

.playlist-items__duration {
    grid-area: duration;
    display: flex;
    align-items: start;
    gap: var(--spacing-xs);

    & :deep(.formkit-outer) {
        inline-size: 6rem;
    }
}

.playlist-items__clock {
    padding-block-start: var(--spacing-sm);
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
    font-variant-numeric: tabular-nums;
}

.playlist-items__actions {
    grid-area: actions;
    display: flex;
    justify-content: flex-end;
    gap: var(--spacing-2xs);
}

@media (min-width: 48rem) {
    .playlist-items__item {
        grid-template-columns: var(--spacing-xl) 1.5rem minmax(0, 1fr) auto auto;
        grid-template-areas: 'handle position slide duration actions';
    }
}
</style>
