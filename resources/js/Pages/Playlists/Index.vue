<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import AppDialog from '@/Components/Organisms/AppDialog.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import PlaylistList from '@/Components/Organisms/PlaylistList.vue';
import type { PlaylistSummary } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';
import { listOf } from '@/Utils/formatting';

export default defineComponent({
    name: 'PlaylistsIndexPage',
    components: { AppButton, AppDialog, ConfirmDialog, Head, PageHeader, PlaylistList },
    props: {
        playlists: {
            type: Array as PropType<PlaylistSummary[]>,
            required: true,
        },
    },
    data() {
        return {
            creating: false,
            createForm: useForm({ name: '' }),
            deleting: null as PlaylistSummary | null,
            deleteForm: useForm({}),
        };
    },
    methods: {
        errorsFor,
        listOf,
        create(): void {
            this.createForm.post('/playlists');
        },
        closeCreate(): void {
            this.creating = false;
            this.createForm.reset();
            this.createForm.clearErrors();
        },
        confirmDelete(): void {
            if (!this.deleting) {
                return;
            }

            this.deleteForm.delete(`/playlists/${this.deleting.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.deleting = null;
                },
            });
        },
    },
});
</script>

<template>
    <Head title="Playlists" />

    <PageHeader title="Playlists" description="The order slides are shown in, and for how long. Each screen runs one playlist.">
        <template #actions>
            <AppButton @click="creating = true">New playlist</AppButton>
        </template>
    </PageHeader>

    <p v-if="playlists.length === 0" class="playlists-page__empty">No playlists yet. Create one, then add slides to it.</p>
    <PlaylistList v-else :playlists="playlists" @delete="deleting = $event" />

    <AppDialog :open="creating" title="New playlist" @close="closeCreate">
        <FormKit type="form" :actions="false" :incomplete-message="false" @submit="create">
            <FormKit
                v-model="createForm.name"
                type="text"
                name="name"
                label="Name"
                placeholder="Weekday mornings"
                validation="required|length:1,255"
                :errors="errorsFor(createForm.errors, 'name')"
            />
            <div class="playlists-page__dialog-actions">
                <AppButton variant="secondary" @click="closeCreate">Cancel</AppButton>
                <AppButton type="submit" :disabled="createForm.processing">Create and add slides</AppButton>
            </div>
        </FormKit>
    </AppDialog>

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete ${deleting?.name ?? 'playlist'}?`"
        :processing="deleteForm.processing"
        @confirm="confirmDelete"
        @close="deleting = null"
    >
        <p v-if="deleting?.screens.length">
            {{ listOf(deleting.screens, 10) }} will show nothing until you give
            {{ deleting.screens.length === 1 ? 'it' : 'them' }} another playlist or restore this one. Its slides aren't deleted.
        </p>
        <p v-else>Its slides aren't deleted.</p>
        <p>You can restore it from Recently deleted for 30 days.</p>
    </ConfirmDialog>
</template>

<style scoped>
.playlists-page__empty {
    padding: var(--spacing-lg);
    border: var(--border-width) dashed var(--color-border-strong);
    border-radius: var(--border-radius-lg);
    color: var(--color-text-muted);
    text-align: center;
}

.playlists-page__dialog-actions {
    display: flex;
    flex-wrap: wrap-reverse;
    justify-content: flex-end;
    gap: var(--spacing-xs);
}
</style>
