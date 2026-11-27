<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import AppInput from '@/Components/Atoms/AppInput.vue';
import FormField from '@/Components/Molecules/FormField.vue';

export default defineComponent({
    name: 'ResetPasswordPage',
    components: { AppButton, AppInput, FormField, Head },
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
        submit(): void {
            this.form.post('/reset-password', {
                onFinish: () => this.form.reset('password', 'password_confirmation'),
            });
        },
    },
});
</script>

<template>
    <Head title="Reset password" />

    <h1 class="reset-password-page__title">Choose a new password</h1>

    <form class="reset-password-page__form" novalidate @submit.prevent="submit">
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

        <FormField id="password" v-slot="field" label="New password" :error="form.errors.password">
            <AppInput
                :id="field.id"
                v-model="form.password"
                type="password"
                name="password"
                autocomplete="new-password"
                required
                autofocus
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

        <AppButton type="submit" block :disabled="form.processing">Reset password</AppButton>
    </form>
</template>

<style scoped>
.reset-password-page__title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
}

.reset-password-page__form {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}
</style>
