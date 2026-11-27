<script lang="ts">
import { reset as resetFormKit } from '@formkit/vue';
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import { errorsFor } from '@/Utils/forms';

export default defineComponent({
    name: 'ResetPasswordPage',
    components: { AppButton, Head },
    props: {
        token: {
            type: String,
            required: true,
        },
        email: {
            type: String,
            default: '',
        },
    },
    data() {
        return {
            form: useForm({
                token: this.token,
                email: this.email,
                password: '',
                password_confirmation: '',
            }),
        };
    },
    methods: {
        err(key: string): string[] {
            return errorsFor(this.form.errors, key);
        },
        submit(): void {
            this.form.post('/reset-password', {
                onFinish: () => this.form.reset('password', 'password_confirmation'),
                onError: () => {
                    resetFormKit('reset-password');
                    resetFormKit('reset-password-confirmation');
                },
            });
        },
    },
});
</script>

<template>
    <Head title="Reset password" />

    <h1 class="reset-password-page__title">Choose a new password</h1>

    <FormKit type="form" :actions="false" :incomplete-message="false" @submit="submit">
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
            id="reset-password"
            v-model="form.password"
            type="password"
            name="password"
            label="New password"
            autocomplete="new-password"
            autofocus
            validation="required"
            :errors="err('password')"
        />
        <FormKit
            id="reset-password-confirmation"
            v-model="form.password_confirmation"
            type="password"
            name="password_confirmation"
            label="Confirm new password"
            autocomplete="new-password"
            validation="required|confirm:password"
            validation-label="Confirmation"
            :errors="err('password_confirmation')"
        />

        <AppButton type="submit" block :disabled="form.processing">Reset password</AppButton>
    </FormKit>
</template>

<style scoped>
.reset-password-page__title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
}
</style>
