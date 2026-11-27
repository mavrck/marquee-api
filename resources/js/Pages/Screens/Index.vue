<script lang="ts">
import { Head } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ScreenList from '@/Components/Organisms/ScreenList.vue';
import type { ScreenSummary } from '@/Types/models';

export default defineComponent({
    name: 'ScreensIndexPage',
    components: { ButtonLink, Head, PageHeader, ScreenList },
    props: {
        screens: {
            type: Array as PropType<ScreenSummary[]>,
            required: true,
        },
    },
});
</script>

<template>
    <Head title="Screens" />

    <PageHeader title="Screens" description="What each display shows, and the devices showing it.">
        <template #actions>
            <ButtonLink href="/screens/create">Add screen</ButtonLink>
        </template>
    </PageHeader>
    <ScreenList :screens="screens" />
</template>
