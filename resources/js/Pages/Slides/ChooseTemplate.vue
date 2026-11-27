<script lang="ts">
import { Head } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import TemplatePicker from '@/Components/Organisms/TemplatePicker.vue';
import type { TemplateSummary } from '@/Types/models';

export default defineComponent({
    name: 'SlidesChooseTemplatePage',
    components: { Head, PageHeader, TemplatePicker },
    props: {
        templates: {
            type: Array as PropType<TemplateSummary[]>,
            required: true,
        },
    },
});
</script>

<template>
    <Head title="Add slide" />

    <PageHeader title="Add slide" description="Choose what kind of slide it is. You'll fill in its settings next." />
    <TemplatePicker :templates="templates" />
</template>
