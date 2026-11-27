<script lang="ts">
import { useForm } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import AppInput from '@/Components/Atoms/AppInput.vue';
import FormField from '@/Components/Molecules/FormField.vue';

/** Change the password. Other signed-in sessions are signed out afterwards. */
export default defineComponent({
    name: 'PasswordForm',
    components: { AppButton, AppInput, FormField },
    data() {
        return {
            form: useForm({
                current_password: '',
                password: '',
                password_confirmation: '',
            }),
        };
    },
    methods: {
        submit(): void {
            this.form.put('/user/password', {
                errorBag: 'updatePassword',
                preserveScroll: true,
                onSuccess: () => this.form.reset(),
                onError: () => {
                    if (this.form.errors.current_password) {
                        this.form.reset('current_password');
                    }

                    this.form.reset('password', 'password_confirmation');
                },
            });
        },
    },
});
</script>

<template>
    <form class="password-form" novalidate @submit.prevent="submit">
        <FormField id="current_password" v-slot="field" label="Current password" :error="form.errors.current_password">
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
        </FormField>

        <FormField id="password" v-slot="field" label="New password" :error="form.errors.password">
            <AppInput
                :id="field.id"
                v-model="form.password"
                type="password"
                name="password"
                autocomplete="new-password"
                required
                :invalid="field.invalid"
                :aria-describedby="field.describedBy"
            />
        </FormField>

        <FormField
            id="password_confirmation"
            v-slot="field"
            label="Confirm new password"
            :error="form.errors.password_confirmation"
        >
            <AppInput
                :id="field.id"
                v-model="form.password_confirmation"
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                required
                :invalid="field.invalid"
                :aria-describedby="field.describedBy"
            />
        </FormField>

        <div class="password-form__actions">
            <AppButton type="submit" :disabled="form.processing">Update password</AppButton>
            <p v-if="form.recentlySuccessful" class="password-form__saved" role="status">
                Password updated. Other sessions have been signed out.
            </p>
        </div>
    </form>
</template>

<style scoped>
.password-form {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.password-form__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: var(--spacing-sm);
}

.password-form__saved {
    color: var(--color-success);
    font-size: var(--font-size-sm);
}
</style>
