<script lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { defineComponent } from 'vue';
import AppButton from '@/Components/Atoms/AppButton.vue';
import AppCheckbox from '@/Components/Atoms/AppCheckbox.vue';
import AppInput from '@/Components/Atoms/AppInput.vue';
import StatusMessage from '@/Components/Atoms/StatusMessage.vue';
import TextLink from '@/Components/Atoms/TextLink.vue';
import FormField from '@/Components/Molecules/FormField.vue';

export default defineComponent({
    name: 'LoginPage',
    components: { AppButton, AppCheckbox, AppInput, FormField, Head, StatusMessage, TextLink },
    props: {
        canResetPassword: {
            type: Boolean,
            default: false,
        },
    },
    data() {
        return {
            form: useForm({
                email: '',
                password: '',
                remember: false,
            }),
        };
    },
    computed: {
        status(): string | null {
            return this.$page.props.flash.status;
        },
    },
    methods: {
        submit(): void {
            this.form.post('/login', {
                onFinish: () => this.form.reset('password'),
            });
        },
    },
});
</script>

<template>
    <Head title="Log in" />

    <h1 class="login-page__title">Log in</h1>

    <StatusMessage v-if="status">{{ status }}</StatusMessage>

    <form class="login-page__form" novalidate @submit.prevent="submit">
        <FormField id="email" v-slot="field" label="Email" :error="form.errors.email">
            <AppInput
                :id="field.id"
                v-model="form.email"
                type="email"
                name="email"
                autocomplete="username"
                required
                autofocus
                :invalid="field.invalid"
                :aria-describedby="field.describedBy"
            />
        </FormField>

        <FormField id="password" v-slot="field" label="Password" :error="form.errors.password">
            <AppInput
                :id="field.id"
                v-model="form.password"
                type="password"
                name="password"
                autocomplete="current-password"
                required
                :invalid="field.invalid"
                :aria-describedby="field.describedBy"
            />
        </FormField>

        <div class="login-page__options">
            <AppCheckbox v-model="form.remember" name="remember" label="Remember me" />
            <TextLink v-if="canResetPassword" href="/forgot-password">Forgot your password?</TextLink>
        </div>

        <AppButton type="submit" block :disabled="form.processing">Log in</AppButton>
    </form>
</template>

<style scoped>
.login-page__title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
}

.login-page__form {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.login-page__options {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-sm);
}
</style>
