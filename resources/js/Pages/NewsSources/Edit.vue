<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import LedLogo from '@/Components/Atoms/LedLogo.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import SettingsSection from '@/Components/Molecules/SettingsSection.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import type { NewsSource } from '@/Types/models';
import { listOf, timeAgo } from '@/Utils/formatting';

export default defineComponent({
    name: 'NewsSourcesEditPage',
    components: { AppButton, ButtonLink, ConfirmDialog, Head, LedLogo, PageHeader, SettingsSection },
    props: {
        source: {
            type: Object as PropType<NewsSource>,
            required: true,
        },
        logoSize: {
            type: Object as PropType<{ width: number; height: number }>,
            required: true,
        },
    },
    data() {
        return {
            form: useForm({
                name: this.source.name,
                feed_url: this.source.feed_url,
                accent_color: this.source.accent_color,
            }),
            confirmingDelete: false,
            deleteForm: useForm({}),
            refreshForm: useForm({}),
            logoForm: useForm({ logo: null as File | null }),
            logoUrlForm: useForm({ logo_url: '' }),
            logoAutomaticForm: useForm({}),
            logoRemoveForm: useForm({}),
            blackLevelForm: useForm({ black_level: this.source.logo_black_level }),
            logoFiles: [] as Array<{ name: string; file: File }>,
        };
    },
    computed: {
        logoOrigin(): string {
            switch (this.source.logo_source) {
                case 'feed':
                    return "From the feed's image.";
                case 'site':
                    return "From the website's icon.";
                case 'upload':
                case 'url':
                    return 'Your own logo. Marquee won\'t replace it automatically.';
                default:
                    return 'No logo yet. Marquee looks in the feed and on the website; you can upload one.';
            }
        },
        inUse(): boolean {
            return this.source.used_by.length > 0;
        },
        /** Set when the server refuses the delete because slides still use the source. */
        deleteError(): string | undefined {
            return (this.deleteForm.errors as Record<string, string | undefined>).news_source;
        },
    },
    methods: {
        listOf,
        timeAgo,
        uploadLogo(): void {
            this.logoForm.logo = this.logoFiles[0]?.file ?? null;
            this.logoForm.post(`/news-sources/${this.source.id}/logo`, {
                preserveScroll: true,
                forceFormData: true,
                onSuccess: () => {
                    this.logoFiles = [];
                    this.logoForm.reset();
                },
            });
        },
        logoFromUrl(): void {
            this.logoUrlForm.post(`/news-sources/${this.source.id}/logo/from-url`, {
                preserveScroll: true,
                onSuccess: () => this.logoUrlForm.reset(),
            });
        },
        findLogo(): void {
            this.logoAutomaticForm.post(`/news-sources/${this.source.id}/logo/automatic`, { preserveScroll: true });
        },
        saveBlackLevel(): void {
            this.blackLevelForm.put(`/news-sources/${this.source.id}/logo/black-level`, { preserveScroll: true });
        },
        removeLogo(): void {
            this.logoRemoveForm.delete(`/news-sources/${this.source.id}/logo`, { preserveScroll: true });
        },
        refresh(): void {
            this.refreshForm.post(`/news-sources/${this.source.id}/refresh`, { preserveScroll: true });
        },
        errors(message: string | undefined): string[] {
            return message ? [message] : [];
        },
        save(): void {
            this.form.put(`/news-sources/${this.source.id}`);
        },
        destroy(): void {
            this.deleteForm.delete(`/news-sources/${this.source.id}`);
        },
    },
});
</script>

<template>
    <Head :title="source.name" />

    <PageHeader :title="source.name" description="Edit this News Source." />

    <SettingsSection title="Feed" description="Changing the URL checks the new feed before saving.">
        <FormKit type="form" :actions="false" :incomplete-message="false" @submit="save">
            <FormKit
                v-model="form.name"
                type="text"
                name="name"
                label="Name"
                validation="required|length:1,255"
                :errors="errors(form.errors.name)"
            />
            <FormKit
                v-model="form.feed_url"
                type="text"
                name="feed_url"
                label="Feed URL"
                inputmode="url"
                validation="required"
                :errors="errors(form.errors.feed_url)"
            />
            <FormKit
                v-model="form.accent_color"
                type="color"
                name="accent_color"
                label="Accent color"
                :errors="errors(form.errors.accent_color)"
            />
            <div class="news-source-edit-page__actions">
                <AppButton type="submit" :disabled="form.processing || !form.isDirty">
                    {{ form.processing ? 'Saving…' : 'Save' }}
                </AppButton>
                <ButtonLink href="/news-sources" variant="secondary">Back to News Sources</ButtonLink>
            </div>
        </FormKit>
    </SettingsSection>

    <SettingsSection
        title="Logo"
        :description="`Shown next to this source's headlines on the display, at ${logoSize.width} × ${logoSize.height} pixels. The preview shows the converted pixels.`"
    >
        <div class="news-source-edit-page__logo">
            <div class="news-source-edit-page__logo-preview">
                <LedLogo
                    v-if="source.logo_url"
                    :src="source.logo_url"
                    :alt="`${source.name} logo as the display shows it`"
                    :width="logoSize.width"
                    :height="logoSize.height"
                    size="large"
                />
                <p class="news-source-edit-page__note">{{ logoOrigin }}</p>
            </div>
            <FormKit type="form" :actions="false" :incomplete-message="false" @submit="uploadLogo">
                <FormKit
                    v-model="logoFiles"
                    type="file"
                    name="logo"
                    label="Upload a logo"
                    accept="image/png,image/jpeg,image/webp,image/gif"
                    help="PNG, JPEG, WebP or GIF, up to 2 MB. Square images work best; transparent areas show as black."
                    validation="required"
                    :errors="errors(logoForm.errors.logo ?? $page.props.errors.logo)"
                />
                <div class="news-source-edit-page__actions">
                    <AppButton type="submit" variant="secondary" :disabled="logoForm.processing">Upload</AppButton>
                    <AppButton variant="ghost" :disabled="logoAutomaticForm.processing" @click="findLogo">Find automatically</AppButton>
                    <AppButton v-if="source.logo_url" variant="ghost" :disabled="logoRemoveForm.processing" @click="removeLogo">Remove</AppButton>
                </div>
            </FormKit>
            <FormKit v-if="source.logo_url" type="form" :actions="false" :incomplete-message="false" @submit="saveBlackLevel">
                <FormKit
                    v-model="blackLevelForm.black_level"
                    type="range"
                    number="integer"
                    name="black_level"
                    label="Black level"
                    min="0"
                    max="128"
                    step="4"
                    :help="`Turns near-black pixels off, for logos on a dark grey or black square. ${blackLevelForm.black_level === 0 ? 'Off.' : `Pixels up to ${blackLevelForm.black_level} of 255 become black.`}`"
                    :errors="errors(blackLevelForm.errors.black_level)"
                />
                <div class="news-source-edit-page__actions">
                    <AppButton type="submit" variant="secondary" :disabled="blackLevelForm.processing || blackLevelForm.black_level === source.logo_black_level">Apply</AppButton>
                </div>
            </FormKit>
            <FormKit type="form" :actions="false" :incomplete-message="false" @submit="logoFromUrl">
                <FormKit
                    v-model="logoUrlForm.logo_url"
                    type="url"
                    name="logo_url"
                    label="Or use an image URL"
                    placeholder="https://example.com/logo.png"
                    validation="required|url"
                    :errors="errors(logoUrlForm.errors.logo_url)"
                />
                <div class="news-source-edit-page__actions">
                    <AppButton type="submit" variant="secondary" :disabled="logoUrlForm.processing">Use this image</AppButton>
                </div>
            </FormKit>
        </div>
    </SettingsSection>

    <SettingsSection title="Headlines" description="Collected every 15 minutes, so displays never wait on the feed.">
        <div class="news-source-edit-page__collection">
            <p v-if="source.status.last_error" class="news-source-edit-page__error" role="status">
                Couldn't update<template v-if="source.status.failing_since"> since {{ timeAgo(source.status.failing_since) }}</template>:
                {{ source.status.last_error }}
            </p>
            <p v-else-if="source.status.last_succeeded_at" class="news-source-edit-page__note">
                Last updated {{ timeAgo(source.status.last_succeeded_at) }}.
            </p>
            <div>
                <AppButton variant="secondary" :disabled="refreshForm.processing" @click="refresh">
                    {{ refreshForm.processing ? 'Refreshing…' : 'Refresh now' }}
                </AppButton>
            </div>
        </div>
    </SettingsSection>

    <SettingsSection title="Delete" description="Remove this feed from Marquee.">
        <div class="news-source-edit-page__delete">
            <p v-if="inUse" class="news-source-edit-page__note">
                Used by {{ listOf(source.used_by, 10) }}. Remove it from
                {{ source.used_by.length === 1 ? 'that slide' : 'those slides' }} before deleting it.
            </p>
            <div>
                <AppButton variant="danger" :disabled="inUse" @click="confirmingDelete = true">Delete News Source</AppButton>
            </div>
        </div>
    </SettingsSection>

    <ConfirmDialog
        :open="confirmingDelete"
        :title="`Delete ${source.name}?`"
        :processing="deleteForm.processing"
        @confirm="destroy"
        @close="confirmingDelete = false"
    >
        <p>Its headlines will no longer be collected. You can restore it from Recently deleted for 30 days.</p>
        <p v-if="deleteError" class="news-source-edit-page__error" role="alert">{{ deleteError }}</p>
    </ConfirmDialog>
</template>

<style scoped>
.news-source-edit-page__actions {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-xs);
}

.news-source-edit-page__logo {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.news-source-edit-page__collection,
.news-source-edit-page__delete {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
}

.news-source-edit-page__note {
    color: var(--color-text-muted);
    font-size: var(--font-size-sm);
}

.news-source-edit-page__error {
    margin-block-start: var(--spacing-xs);
    color: var(--color-error);
}
</style>
