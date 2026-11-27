<script lang="ts">
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import AppDialog from '@/Components/Organisms/AppDialog.vue';

/** "Are you sure?" for destructive actions. The message goes in the default slot. */
export default defineComponent({
    name: 'ConfirmDialog',
    components: { AppButton, AppDialog },
    props: {
        open: {
            type: Boolean,
            required: true,
        },
        title: {
            type: String,
            required: true,
        },
        confirmLabel: {
            type: String,
            default: 'Delete',
        },
        processing: {
            type: Boolean,
            default: false,
        },
    },
    emits: {
        confirm: () => true,
        close: () => true,
    },
});
</script>

<template>
    <AppDialog :open="open" :title="title" @close="$emit('close')">
        <slot />
        <template #actions>
            <AppButton variant="secondary" :disabled="processing" @click="$emit('close')">Cancel</AppButton>
            <AppButton variant="danger" :disabled="processing" @click="$emit('confirm')">{{ confirmLabel }}</AppButton>
        </template>
    </AppDialog>
</template>
