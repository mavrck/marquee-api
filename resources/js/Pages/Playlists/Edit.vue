<script lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import PlaylistItemsEditor from '@/Components/Organisms/PlaylistItemsEditor.vue';
import SlidePickerDialog from '@/Components/Organisms/SlidePickerDialog.vue';
import type { PlaylistDetail, PlaylistFormData, PlaylistItemInput, PlaylistSlideOption } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';
import { clockDuration, listOf, spokenDuration } from '@/Utils/formatting';

let newItemCount = 0;

/**
 * The playlist editor. Changes stay in the browser until Save, which sends the name
 * and the whole ordered list together; the server checks it all before saving.
 */
export default defineComponent({
    name: 'PlaylistsEditPage',
    components: { AppButton, ConfirmDialog, Head, PageHeader, PlaylistItemsEditor, SlidePickerDialog },
    props: {
        playlist: {
            type: Object as PropType<PlaylistDetail>,
            required: true,
        },
        slides: {
            type: Array as PropType<PlaylistSlideOption[]>,
            required: true,
        },
        defaultDurationS: {
            type: Number,
            required: true,
        },
        durationLimits: {
            type: Object as PropType<{ min: number; max: number }>,
            required: true,
        },
    },
    data() {
        return {
            form: useForm<PlaylistFormData>({
                name: this.playlist.name,
                items: this.toInputs(this.playlist.items),
            }),
            picking: false,
            confirmingDelete: false,
            deleteForm: useForm({}),
            removeNavigationGuard: null as (() => void) | null,
        };
    },
    computed: {
        totalSeconds(): number {
            return this.form.items.reduce((sum, item) => sum + (Number(item.duration_s) || 0), 0);
        },
        errors(): Partial<Record<string, string>> {
            return this.form.errors as Partial<Record<string, string>>;
        },
        screenNames(): string[] {
            return this.playlist.screens.map((screen) => `${screen.name} (${screen.size})`);
        },
    },
    mounted(): void {
        window.addEventListener('beforeunload', this.warnBeforeUnload);
        this.removeNavigationGuard = router.on('before', (event) => {
            const leaving = event.detail.visit.method === 'get';

            if (leaving && this.form.isDirty && !window.confirm('Leave without saving your changes to this playlist?')) {
                event.preventDefault();
            }
        });
    },
    beforeUnmount(): void {
        window.removeEventListener('beforeunload', this.warnBeforeUnload);
        this.removeNavigationGuard?.();
    },
    methods: {
        clockDuration,
        errorsFor,
        listOf,
        spokenDuration,
        toInputs(items: PlaylistDetail['items']): PlaylistItemInput[] {
            return items.map((item) => ({ key: item.id, id: item.id, slide_id: item.slide_id, duration_s: item.duration_s }));
        },
        warnBeforeUnload(event: BeforeUnloadEvent): void {
            if (this.form.isDirty) {
                event.preventDefault();
            }
        },
        move(from: number, to: number): void {
            const [item] = this.form.items.splice(from, 1);
            this.form.items.splice(to, 0, item);
        },
        remove(index: number): void {
            this.form.items.splice(index, 1);
        },
        add(slideId: string): void {
            newItemCount += 1;
            this.form.items.push({ key: `new-${newItemCount}`, id: null, slide_id: slideId, duration_s: this.defaultDurationS });
            this.picking = false;
        },
        save(): void {
            this.form
                .transform((data) => ({
                    name: data.name,
                    items: data.items.map(({ id, slide_id, duration_s }) => ({ id, slide_id, duration_s })),
                }))
                .put(`/playlists/${this.playlist.id}`, {
                    preserveScroll: true,
                    // The page comes back with the saved items (new ones now have IDs);
                    // they become the form's new baseline. A failed save keeps your edits.
                    onSuccess: () => {
                        this.form.defaults({ name: this.playlist.name, items: this.toInputs(this.playlist.items) });
                        this.form.reset();
                    },
                });
        },
        discard(): void {
            this.form.reset();
            this.form.clearErrors();
        },
        destroy(): void {
            this.form.reset();
            this.deleteForm.delete(`/playlists/${this.playlist.id}`);
        },
    },
});
</script>

<template>
    <Head :title="playlist.name" />

    <PageHeader :title="playlist.name">
        <template #actions>
            <AppButton variant="secondary" @click="confirmingDelete = true">Delete playlist</AppButton>
        </template>
    </PageHeader>

    <FormKit type="form" :actions="false" :incomplete-message="false" @submit="save">
        <div class="playlist-edit-page">
            <section class="playlist-edit-page__panel" aria-label="Playlist details">
                <FormKit
                    v-model="form.name"
                    type="text"
                    name="name"
                    label="Name"
                    validation="required|length:1,255"
                    :errors="errorsFor(errors, 'name')"
                />
                <p class="playlist-edit-page__meta">
                    <template v-if="screenNames.length">Showing on {{ listOf(screenNames) }}.</template>
                    <template v-else>Not on any screen yet.</template>
                </p>
            </section>

            <section class="playlist-edit-page__panel" aria-labelledby="playlist-slides-heading">
                <header class="playlist-edit-page__slides-header">
                    <h2 id="playlist-slides-heading" class="playlist-edit-page__heading">Slides</h2>
                    <p class="playlist-edit-page__meta">
                        {{ form.items.length }} {{ form.items.length === 1 ? 'slide' : 'slides' }} ·
                        <time :datetime="`PT${totalSeconds}S`" :title="spokenDuration(totalSeconds)">{{ clockDuration(totalSeconds) }}</time>
                        per loop
                    </p>
                </header>

                <p v-if="form.items.length === 0" class="playlist-edit-page__empty">
                    No slides yet. Add one, then drag or use the arrows to put them in order.
                </p>
                <PlaylistItemsEditor
                    v-else
                    :items="form.items"
                    :slides="slides"
                    :errors="errors"
                    :duration-limits="durationLimits"
                    @move="move"
                    @remove="remove"
                />

                <div>
                    <AppButton variant="secondary" @click="picking = true">Add slide</AppButton>
                </div>
            </section>

            <div class="playlist-edit-page__savebar" :class="{ 'playlist-edit-page__savebar--dirty': form.isDirty }">
                <p class="playlist-edit-page__status" role="status">
                    {{ form.isDirty ? 'Unsaved changes' : 'All changes saved' }}
                </p>
                <div class="playlist-edit-page__savebar-actions">
                    <AppButton variant="ghost" :disabled="!form.isDirty || form.processing" @click="discard">Discard</AppButton>
                    <AppButton type="submit" :disabled="!form.isDirty || form.processing">
                        {{ form.processing ? 'Saving…' : 'Save' }}
                    </AppButton>
                </div>
            </div>
        </div>
    </FormKit>

    <SlidePickerDialog :open="picking" :slides="slides" @pick="add" @close="picking = false" />

    <ConfirmDialog
        :open="confirmingDelete"
        :title="`Delete ${playlist.name}?`"
        :processing="deleteForm.processing"
        @confirm="destroy"
        @close="confirmingDelete = false"
    >
        <p v-if="playlist.screens.length">
            {{ listOf(playlist.screens.map((screen) => screen.name), 10) }} will show nothing until you give
            {{ playlist.screens.length === 1 ? 'it' : 'them' }} another playlist or restore this one. Its slides aren't deleted.
        </p>
        <p v-else>Its slides aren't deleted.</p>
        <p>You can restore it from Recently deleted for 30 days.</p>
    </ConfirmDialog>
</template>

<style scoped>
.playlist-edit-page {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
    max-inline-size: 56rem;
}

.playlist-edit-page__panel {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
    padding: var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.playlist-edit-page__slides-header {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: space-between;
    gap: var(--spacing-xs);
}

.playlist-edit-page__heading {
    font-size: var(--font-size-base);
    font-weight: var(--font-weight-semibold);
}

.playlist-edit-page__meta,
.playlist-edit-page__empty {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

/* Stays in view at the bottom of the screen while there are unsaved changes. */
.playlist-edit-page__savebar {
    position: sticky;
    inset-block-end: 0;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-xs);
    padding: var(--spacing-sm) var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: color-mix(in oklch, var(--color-surface), transparent 5%);
    backdrop-filter: blur(8px);
    transition: box-shadow var(--transition-base);
}

.playlist-edit-page__savebar--dirty {
    border-color: var(--color-accent);
    box-shadow: var(--shadow-md);
}

.playlist-edit-page__status {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.playlist-edit-page__savebar-actions {
    display: flex;
    gap: var(--spacing-xs);
}

@media (min-width: 48rem) {
    .playlist-edit-page__panel {
        padding: var(--spacing-lg);
    }
}
</style>
