<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import NewsSourceList from '@/Components/Organisms/NewsSourceList.vue';
import type { NewsSource } from '@/Types/models';

export default defineComponent({
    name: 'NewsSourcesIndexPage',
    components: { ButtonLink, ConfirmDialog, Head, NewsSourceList, PageHeader },
    props: {
        sources: {
            type: Array as PropType<NewsSource[]>,
            required: true,
        },
    },
    data() {
        return {
            deleting: null as NewsSource | null,
            deleteForm: useForm({}),
        };
    },
    computed: {
        /** Set when the server refuses the delete because slides still use the source. */
        deleteError(): string | undefined {
            return (this.deleteForm.errors as Record<string, string | undefined>).news_source;
        },
    },
    methods: {
        confirmDelete(): void {
            if (!this.deleting) {
                return;
            }

            this.deleteForm.delete(`/news-sources/${this.deleting.id}`, {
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
    <Head title="News Sources" />

    <PageHeader title="News Sources" description="RSS and Atom feeds that news slides show headlines from.">
        <template #actions>
            <ButtonLink href="/news-sources/create">Add News Source</ButtonLink>
        </template>
    </PageHeader>

    <p v-if="sources.length === 0" class="news-sources-page__empty">
        No News Sources yet. Add a feed by its URL, or paste a site's homepage and Marquee will find its feed.
    </p>
    <NewsSourceList v-else :sources="sources" @delete="deleting = $event" />

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete ${deleting?.name ?? 'News Source'}?`"
        :processing="deleteForm.processing"
        @confirm="confirmDelete"
        @close="deleting = null"
    >
        <p>Its headlines will no longer be collected. You can restore it from Recently deleted for 30 days.</p>
        <p v-if="deleteError" class="news-sources-page__error" role="alert">{{ deleteError }}</p>
    </ConfirmDialog>
</template>

<style scoped>
.news-sources-page__empty {
    padding: var(--spacing-lg);
    border: var(--border-width) dashed var(--color-border-strong);
    border-radius: var(--border-radius-lg);
    color: var(--color-text-muted);
    text-align: center;
}

.news-sources-page__error {
    margin-block-start: var(--spacing-xs);
    color: var(--color-error);
}
</style>
