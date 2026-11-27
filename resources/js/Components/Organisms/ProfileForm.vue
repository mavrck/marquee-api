<script lang="ts">
import { useForm } from '@inertiajs/vue3';
import { defineComponent, type PropType } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import AppInput from '@/Components/Atoms/AppInput.vue';
import FormField from '@/Components/Molecules/FormField.vue';
import type { User } from '@/Types/models';

/** Name and email. Changing the email asks for the current password. */
export default defineComponent({
    name: 'ProfileForm',
    components: { AppButton, AppInput, FormField },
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
    <form class="profile-form" novalidate @submit.prevent="submit">
        <FormField id="name" v-slot="field" label="Name" :error="form.errors.name">
            <AppInput
                :id="field.id"
                v-model="form.name"
                name="name"
                autocomplete="name"
                required
                :invalid="field.invalid"
                :aria-describedby="field.describedBy"
            />
        </FormField>

        <FormField id="email" v-slot="field" label="Email" :error="form.errors.email">
            <AppInput
                :id="field.id"
                v-model="form.email"
                type="email"
                name="email"
                autocomplete="username"
                required
                :invalid="field.invalid"
                :aria-describedby="field.describedBy"
            />
        </FormField>

        <FormField
            v-if="changingEmail"
            id="profile_current_password"
            v-slot="field"
            label="Current password"
            :error="form.errors.current_password"
        >
            <AppInput
                :id="field.id"
                v-model="form.current_password"
                type="password"
                name="current_password"
                autocomplete="current-password"
                required
                :invalid="field.invalid"
                :aria-describedby="field.describedBy"
            />
            <p class="profile-form__hint">Needed to change the email you sign in with.</p>
        </FormField>

        <div class="profile-form__actions">
            <AppButton type="submit" :disabled="form.processing || !form.isDirty">Save</AppButton>
            <p v-if="form.recentlySuccessful" class="profile-form__saved" role="status">Saved.</p>
        </div>
    </form>
</template>

<style scoped>
.profile-form {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.profile-form__hint {
    color: var(--color-text-muted);
    font-size: var(--font-size-xs);
}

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
