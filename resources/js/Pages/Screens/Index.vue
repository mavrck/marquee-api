<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import ScreenList from '@/Components/Organisms/ScreenList.vue';
import type { ScreenSummary } from '@/Types/models';

export default defineComponent({
    name: 'ScreensIndexPage',
    components: { ButtonLink, ConfirmDialog, Head, PageHeader, ScreenList },
    props: {
        screens: {
            type: Array as PropType<ScreenSummary[]>,
            required: true,
        },
    },
    data() {
        return {
            deleting: null as ScreenSummary | null,
            deleteForm: useForm({}),
        };
    },
    methods: {
        confirmDelete(): void {
            if (!this.deleting) {
                return;
            }

            this.deleteForm.delete(`/screens/${this.deleting.id}`, {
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
    <Head title="Screens" />

    <PageHeader title="Screens" description="A screen is what one or more LED displays show: its size, time zone, brightness and playlist. Each physical display is a device on a screen with its own API token, so displays on the same screen always show the same thing.">
        <template #actions>
            <ButtonLink href="/screens/create">Add screen</ButtonLink>
        </template>
    </PageHeader>
    <ScreenList :screens="screens" @delete="deleting = $event" />

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete ${deleting?.name ?? 'screen'}?`"
        :processing="deleteForm.processing"
        @confirm="confirmDelete"
        @close="deleting = null"
    >
        <p v-if="deleting?.device_count">
            {{ deleting.device_count === 1 ? 'Its device stops' : `Its ${deleting.device_count} devices stop` }} working until you restore it.
        </p>
        <p>You can restore it from Recently deleted for 30 days.</p>
    </ConfirmDialog>
</template>
