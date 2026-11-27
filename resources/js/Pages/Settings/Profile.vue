<script lang="ts">
import { Head } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import PageHeader from '@/Components/Molecules/PageHeader.vue';
import SettingsSection from '@/Components/Molecules/SettingsSection.vue';
import PasswordForm from '@/Components/Organisms/PasswordForm.vue';
import ProfileForm from '@/Components/Organisms/ProfileForm.vue';
import type { User } from '@/Types/models';

export default defineComponent({
    name: 'SettingsProfilePage',
    components: { Head, PageHeader, PasswordForm, ProfileForm, SettingsSection },
    computed: {
        user(): User {
            return this.$page.props.auth.user as User;
        },
    },
});
</script>

<template>
    <Head title="Account" />

    <PageHeader title="Account" />

    <SettingsSection title="Profile" description="Your name, and the email address you sign in with.">
        <ProfileForm :user="user" />
    </SettingsSection>

    <SettingsSection title="Password" description="Changing it signs you out everywhere else.">
        <PasswordForm />
    </SettingsSection>
</template>
