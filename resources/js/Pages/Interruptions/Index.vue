<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import ButtonLink from '@/Components/Atoms/ButtonLink.vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import ConfirmDialog from '@/Components/Organisms/ConfirmDialog.vue';
import InterruptionList from '@/Components/Organisms/InterruptionList.vue';
import type { Interruption } from '@/Types/models';

export default defineComponent({
    name: 'InterruptionsIndexPage',
    components: { ButtonLink, ConfirmDialog, Head, InterruptionList, PageHeader },
    props: {
        now: {
            type: Array as PropType<Interruption[]>,
            required: true,
        },
        scheduled: {
            type: Array as PropType<Interruption[]>,
            required: true,
        },
        ended: {
            type: Array as PropType<Interruption[]>,
            required: true,
        },
    },
    data() {
        return {
            clearing: null as Interruption | null,
            deleting: null as Interruption | null,
            actionForm: useForm({}),
        };
    },
    methods: {
        clear(): void {
            if (!this.clearing) {
                return;
            }

            this.actionForm.post(`/interruptions/${this.clearing.id}/clear`, {
                preserveScroll: true,
                onSuccess: () => {
                    this.clearing = null;
                },
            });
        },
        destroy(): void {
            if (!this.deleting) {
                return;
            }

            this.actionForm.delete(`/interruptions/${this.deleting.id}`, {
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
    <Head title="Interruptions" />

    <PageHeader
        title="Interruptions"
        description="Shown straight away on screens that allow them, then again every so often until they stop. Devices check about every 30 seconds."
    >
        <template #actions>
            <ButtonLink href="/interruptions/create">Send a message</ButtonLink>
        </template>
    </PageHeader>

    <section class="interruptions-page__section" aria-labelledby="interruptions-now">
        <h2 id="interruptions-now" class="interruptions-page__heading">Now</h2>
        <p v-if="now.length === 0" class="interruptions-page__empty">Nothing is interrupting your screens.</p>
        <InterruptionList v-else :interruptions="now" @clear="clearing = $event" @delete="deleting = $event" />
    </section>

    <section v-if="scheduled.length" class="interruptions-page__section" aria-labelledby="interruptions-scheduled">
        <h2 id="interruptions-scheduled" class="interruptions-page__heading">Scheduled</h2>
        <InterruptionList :interruptions="scheduled" @clear="clearing = $event" @delete="deleting = $event" />
    </section>

    <section v-if="ended.length" class="interruptions-page__section" aria-labelledby="interruptions-ended">
        <h2 id="interruptions-ended" class="interruptions-page__heading">Ended</h2>
        <InterruptionList :interruptions="ended" ended @delete="deleting = $event" />
    </section>

    <ConfirmDialog
        :open="clearing !== null"
        :title="`Clear ${clearing?.title ?? 'this'}?`"
        confirm-label="Clear"
        :processing="actionForm.processing"
        @confirm="clear"
        @close="clearing = null"
    >
        <p>It stops now, within about 30 seconds on the devices, and moves to Ended.</p>
    </ConfirmDialog>

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete ${deleting?.title ?? 'this'}?`"
        :processing="actionForm.processing"
        @confirm="destroy"
        @close="deleting = null"
    >
        <p>It's removed for good. A weather or calendar source may add it again if it's still current.</p>
    </ConfirmDialog>
</template>

<style scoped>
.interruptions-page__section {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-sm);
    margin-block-end: var(--spacing-lg);
}

.interruptions-page__heading {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-semibold);
}

.interruptions-page__empty {
    padding: var(--spacing-lg);
    border: var(--border-width) dashed var(--color-border-strong);
    border-radius: var(--border-radius-lg);
    color: var(--color-text-muted);
    text-align: center;
}
</style>
