<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, toRaw, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import SettingsSection from '@/Components/Molecules/SettingsSection.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import SlideForm from '@/Components/Organisms/SlideForm.vue';
import type { NewsSourceOption, SlideFormData, SlideSettings, TemplateSummary, TimezoneGroup } from '@/Types/models';
import { listOf } from '@/Utils/formatting';

export default defineComponent({
    name: 'SlidesEditPage',
    components: { AppButton, ConfirmDialog, Head, PageHeader, SettingsSection, SlideForm },
    props: {
        slide: {
            type: Object as PropType<{ id: string; name: string; used_in: string[] }>,
            required: true,
        },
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
                name: this.slide.name,
                // A copy, so editing the form never changes the page's props.
                settings: structuredClone(toRaw(this.settings)),
            }),
            confirmingDelete: false,
            deleteForm: useForm({}),
        };
    },
    methods: {
        listOf,
        save(): void {
            this.form.put(`/slides/${this.slide.id}`);
        },
        destroy(): void {
            this.deleteForm.delete(`/slides/${this.slide.id}`);
        },
    },
});
</script>

<template>
    <Head :title="slide.name" />

    <PageHeader :title="slide.name" :description="`${template.name} slide`" />
    <SlideForm :form="form" :template="template" :news-sources="newsSources" :timezones="timezones" submit-label="Save" @submit="save" />

    <SettingsSection class="slide-edit-page__danger" title="Delete" description="Remove this slide from Marquee.">
        <div class="slide-edit-page__delete">
            <p v-if="slide.used_in.length" class="slide-edit-page__note">
                It's in {{ listOf(slide.used_in, 10) }}, and will be removed from
                {{ slide.used_in.length === 1 ? 'it' : 'them' }}.
            </p>
            <div>
                <AppButton variant="danger" @click="confirmingDelete = true">Delete slide</AppButton>
            </div>
        </div>
    </SettingsSection>

    <ConfirmDialog
        :open="confirmingDelete"
        :title="`Delete ${slide.name}?`"
        :processing="deleteForm.processing"
        @confirm="destroy"
        @close="confirmingDelete = false"
    >
        <p>It's taken out of its playlists, and put back if you restore it. You can restore it from Recently deleted for 30 days.</p>
    </ConfirmDialog>
</template>

<style scoped>
/* Same width as the form above it. */
.slide-edit-page__danger {
    max-inline-size: var(--layout-form-width);
}

.slide-edit-page__delete {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
}

.slide-edit-page__note {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}
</style>
