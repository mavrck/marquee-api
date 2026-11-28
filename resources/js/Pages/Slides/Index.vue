<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import SlideList from '@/Components/Organisms/SlideList.vue';
import type { SlideSummary } from '@/Types/models';
import { listOf } from '@/Utils/formatting';

export default defineComponent({
    name: 'SlidesIndexPage',
    components: { ButtonLink, ConfirmDialog, Head, PageHeader, SlideList },
    props: {
        slides: {
            type: Array as PropType<SlideSummary[]>,
            required: true,
        },
    },
    data() {
        return {
            deleting: null as SlideSummary | null,
            deleteForm: useForm({}),
        };
    },
    methods: {
        listOf,
        confirmDelete(): void {
            if (!this.deleting) {
                return;
            }

            this.deleteForm.delete(`/slides/${this.deleting.id}`, {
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
    <Head title="Slides" />

    <PageHeader title="Slides" description="Templates filled in with your settings, ready to add to playlists.">
        <template #actions>
            <ButtonLink href="/slides/create">Add slide</ButtonLink>
        </template>
    </PageHeader>

    <SlideList :slides="slides" @delete="deleting = $event" />

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete ${deleting?.name ?? 'slide'}?`"
        :processing="deleteForm.processing"
        @confirm="confirmDelete"
        @close="deleting = null"
    >
        <p v-if="deleting?.used_in.length">
            It will also be taken out of {{ listOf(deleting.used_in, 10) }}, and put back if you restore it.
        </p>
        <p>You can restore it from Recently deleted for 30 days.</p>
    </ConfirmDialog>
</template>
