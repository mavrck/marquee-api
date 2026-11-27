<script lang="ts">
import { useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import type { User } from '@/Types/models';
import { errorsFor } from '@/Utils/forms';

/** Name and email. Changing the email asks for the current password. */
export default defineComponent({
    name: 'ProfileForm',
    components: { AppButton },
    props: {
        user: {
            type: Object as PropType<User>,
            required: true,
        },
    },
    data() {
        return {
            form: useForm({
                name: this.user.name,
                email: this.user.email,
                current_password: '',
            }),
        };
    },
    computed: {
        changingEmail(): boolean {
            return this.form.email.trim().toLowerCase() !== this.user.email.toLowerCase();
        },
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.form.errors, key);
        },
        submit(): void {
            this.form.put('/user/profile-information', {
                errorBag: 'updateProfileInformation',
                preserveScroll: true,
                onSuccess: () => {
                    this.form.reset('current_password');
                    // The saved values become the new baseline, so the form is clean again.
                    this.form.defaults();
                },
            });
        },
    },
});
</script>

<template>
    <FormKit type="form" :actions="false" :incomplete-message="false" @submit="submit">
        <FormKit
            v-model="form.name"
            type="text"
            name="name"
            label="Name"
            autocomplete="name"
            validation="required|length:1,255"
            :errors="err('name')"
        />
        <FormKit
            v-model="form.email"
            type="email"
            name="email"
            label="Email"
            autocomplete="username"
            validation="required|email"
            :errors="err('email')"
        />
        <FormKit
            v-if="changingEmail"
            v-model="form.current_password"
            type="password"
            name="current_password"
            label="Current password"
            help="Needed to change the email you sign in with."
            autocomplete="current-password"
            validation="required"
            :errors="err('current_password')"
        />

        <div class="profile-form__actions">
            <AppButton type="submit" :disabled="form.processing || !form.isDirty">Save</AppButton>
            <p v-if="form.recentlySuccessful" class="profile-form__saved" role="status">Saved.</p>
        </div>
    </FormKit>
</template>

<style scoped>
.profile-form__actions {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
}

.profile-form__saved {
    color: var(--color-success);
    font-size: var(--font-size-sm);
}
</style>
