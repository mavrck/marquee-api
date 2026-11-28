<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, toRaw, type PropType } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import SlideForm from '@/Components/Organisms/SlideForm.vue';
import type { NewsSourceOption, SlideFormData, SlideSettings, TemplateSummary, TimezoneGroup } from '@/Types/models';

export default defineComponent({
    name: 'SlidesCreatePage',
    components: { Head, PageHeader, SlideForm },
    props: {
        template: {
            type: Object as PropType<TemplateSummary>,
            required: true,
        },
        settings: {
            type: Object as PropType<SlideSettings>,
            required: true,
        },
        newsSources: {
            type: Array as PropType<NewsSourceOption[]>,
            required: true,
        },
        timezones: {
            type: Array as PropType<TimezoneGroup[]>,
            required: true,
        },
    },
    data() {
        return {
            form: useForm<SlideFormData>({
                name: '',
                template: this.template.key,
                // A copy, so editing the form never changes the page's props.
                settings: structuredClone(toRaw(this.settings)),
            }),
        };
    },
    methods: {
        save(): void {
            this.form.post('/slides');
        },
    },
});
</script>

<template>
    <Head :title="`New ${template.name} slide`" />

    <PageHeader :title="`New ${template.name} slide`" :description="template.description" />
    <SlideForm :form="form" :template="template" :news-sources="newsSources" :timezones="timezones" submit-label="Add slide" @submit="save" />
</template>
