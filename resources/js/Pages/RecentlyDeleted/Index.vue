<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import { timeAgo } from '@/Utils/formatting';

interface DeletedItem {
    id: string;
    name: string;
    /** ISO 8601. */
    deleted_at: string;
    /** ISO 8601: when it's deleted for good. */
    purge_at: string;
}

interface DeletedGroup {
    type: string;
    label: string;
    items: DeletedItem[];
}

export default defineComponent({
    name: 'RecentlyDeletedPage',
    components: { AppButton, ConfirmDialog, Head, PageHeader },
    props: {
        groups: {
            type: Array as PropType<DeletedGroup[]>,
            required: true,
        },
        restorableDays: {
            type: Number,
            required: true,
        },
    },
    data() {
        return {
            form: useForm({}),
            /** "type:id" of the item being restored, for its button. */
            restoring: null as string | null,
            deleting: null as { type: string; item: DeletedItem } | null,
        };
    },
    methods: {
        timeAgo,
        purgeDate(iso: string): string {
            return new Date(iso).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
        },
        restore(type: string, item: DeletedItem): void {
            this.restoring = `${type}:${item.id}`;
            this.form.post(`/recently-deleted/${type}/${item.id}/restore`, {
                preserveScroll: true,
                onFinish: () => {
                    this.restoring = null;
                },
            });
        },
        deleteForGood(): void {
            if (!this.deleting) {
                return;
            }

            this.form.delete(`/recently-deleted/${this.deleting.type}/${this.deleting.item.id}`, {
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
    <Head title="Recently deleted" />

    <PageHeader
        title="Recently deleted"
        :description="`Screens, playlists, slides, news sources, weather alerts and calendars you delete stay here for ${restorableDays} days. Restore one to put it back as it was (a restored slide goes back into its playlists); after that it's deleted for good.`"
    />

    <p v-if="groups.length === 0" class="recently-deleted-page__empty">Nothing deleted in the last {{ restorableDays }} days.</p>

    <section v-for="group in groups" :key="group.type" class="recently-deleted-page__section" :aria-labelledby="`deleted-${group.type}`">
        <h2 :id="`deleted-${group.type}`" class="recently-deleted-page__heading">{{ group.label }}</h2>
        <ul class="recently-deleted-page__list" role="list">
            <li v-for="item in group.items" :key="item.id" class="recently-deleted-page__item">
                <div class="recently-deleted-page__info">
                    <p class="recently-deleted-page__name">{{ item.name }}</p>
                    <p class="recently-deleted-page__meta">
                        Deleted {{ timeAgo(item.deleted_at) }} · gone for good on {{ purgeDate(item.purge_at) }}
                    </p>
                </div>
                <div class="recently-deleted-page__actions">
                    <AppButton variant="secondary" :disabled="restoring === `${group.type}:${item.id}`" @click="restore(group.type, item)">
                        {{ restoring === `${group.type}:${item.id}` ? 'Restoring…' : 'Restore' }}
                    </AppButton>
                    <AppButton variant="ghost" @click="deleting = { type: group.type, item }">Delete forever</AppButton>
                </div>
            </li>
        </ul>
    </section>

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete ${deleting?.item.name ?? 'this'} forever?`"
        confirm-label="Delete forever"
        :processing="form.processing"
        @confirm="deleteForGood"
        @close="deleting = null"
    >
        <p>It can't be restored after this.</p>
    </ConfirmDialog>
</template>

<style scoped>
.recently-deleted-page__empty {
    padding: var(--spacing-lg);
    border: var(--border-width) dashed var(--color-border-strong);
    border-radius: var(--border-radius-lg);
    color: var(--color-text-muted);
    text-align: center;
}

.recently-deleted-page__section {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
    margin-block-end: var(--spacing-lg);
}

.recently-deleted-page__heading {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-semibold);
}

.recently-deleted-page__list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-xs);
}

.recently-deleted-page__item {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-sm);
    padding: var(--spacing-sm) var(--spacing-md);
    border: var(--border-width) solid var(--color-border);
    border-radius: var(--border-radius-lg);
    background-color: var(--color-surface);
}

.recently-deleted-page__info {
    flex: 1;
    min-inline-size: 12rem;
}

.recently-deleted-page__name {
    font-weight: var(--font-weight-medium);
    overflow-wrap: anywhere;
}

.recently-deleted-page__meta {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

.recently-deleted-page__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-2xs);
}
</style>
