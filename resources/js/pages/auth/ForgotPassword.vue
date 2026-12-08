<script setup lang="ts">
import AppInlineNotice from '@/components/AppInlineNotice.vue';
import AuthInput from '@/components/AuthInput.vue';
import AuthPrimaryButton from '@/components/AuthPrimaryButton.vue';
import InputError from '@/components/InputError.vue';
import { Spinner } from '@/components/ui/spinner';
import AuthSplitLayout from '@/layouts/auth/AuthSplitLayout.vue';
import {
    consumePasswordRecoveryEmail,
    storeLoginEmail,
} from '@/utils/passwordRecoveryEmail';
import { Form, Head, Link } from '@inertiajs/vue3';
import { Send } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

const props = defineProps<{
    status?: string;
    submittedEmail?: string;
    serviceError?: string;
}>();

const email = ref('');
const emailTouched = ref(false);
const returnEmail = ref('');
const prefillError = ref('');
const validEmail = computed(() =>
    /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()),
);
const emailError = computed(() => {
    if (!emailTouched.value || validEmail.value) return '';
    return email.value.trim()
        ? 'Informe um e-mail válido.'
        : 'Informe seu e-mail.';
});

const handleRecoverySuccess = () => {
    email.value = '';
    emailTouched.value = false;
};

const rememberLoginEmail = () => {
    returnEmail.value =
        email.value.trim() || props.submittedEmail || returnEmail.value;

    if (returnEmail.value) {
        try {
            storeLoginEmail(returnEmail.value);
        } catch (error) {
            console.error(
                'Não foi possível lembrar o e-mail para voltar ao login:',
                error,
            );
            prefillError.value =
                'Não foi possível lembrar seu e-mail para voltar ao login. Informe-o novamente ao retornar.';
        }
    }
};

onMounted(() => {
    try {
        email.value = consumePasswordRecoveryEmail();
    } catch (error) {
        console.error(
            'Não foi possível preencher o e-mail na recuperação de acesso:',
            error,
        );
        prefillError.value =
            'Não foi possível preencher o e-mail automaticamente. Informe-o abaixo para continuar.';
    }

    if (email.value || props.submittedEmail) {
        rememberLoginEmail();
    }
});
</script>

<template>
    <AuthSplitLayout
        title-id="recovery-title"
        @navigate-to-login="rememberLoginEmail"
    >
        <Head title="Recuperar acesso" />

        <div class="mb-6 text-center">
            <h1
                id="recovery-title"
                class="text-2xl font-bold text-gray-800 dark:text-foreground"
            >
                Recuperar acesso
            </h1>
            <p
                v-if="!status"
                class="mt-1 text-sm text-gray-600 dark:text-muted-foreground"
            >
                Informe seu e-mail para receber um link de recuperação
            </p>
        </div>

        <AppInlineNotice
            v-if="status"
            class="mb-5"
            :message="status"
            :dismissible="false"
        >
            <span
                v-if="submittedEmail"
                class="mt-1 block font-medium break-all"
                >{{ submittedEmail }}</span
            >
        </AppInlineNotice>

        <AppInlineNotice
            v-if="serviceError"
            variant="error"
            class="mb-5"
            :message="serviceError"
            :dismissible="false"
        />

        <p
            v-if="prefillError"
            role="alert"
            class="mb-4 text-sm text-destructive"
        >
            {{ prefillError }}
        </p>

        <div class="space-y-6">
            <Form
                action="/forgot-password"
                method="post"
                :reset-on-success="['email']"
                @before="rememberLoginEmail"
                @success="handleRecoverySuccess"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <label
                        for="email"
                        class="block text-sm font-medium text-gray-700 dark:text-foreground"
                    >
                        E-mail
                    </label>
                    <AuthInput
                        id="email"
                        type="email"
                        name="email"
                        v-model="email"
                        required
                        autocomplete="email"
                        placeholder="seu@email.com"
                        :aria-invalid="
                            errors.email || emailError ? 'true' : undefined
                        "
                        :aria-describedby="
                            errors.email || emailError
                                ? 'recovery-email-error'
                                : undefined
                        "
                        @blur="emailTouched = true"
                    />
                    <InputError
                        id="recovery-email-error"
                        role="alert"
                        :message="errors.email || emailError"
                    />
                </div>

                <AuthPrimaryButton
                    type="submit"
                    class="mt-3"
                    :disabled="processing || !validEmail"
                    data-test="email-password-reset-link-button"
                >
                    <Spinner v-if="processing" />
                    <Send v-else aria-hidden="true" />
                    Enviar link
                </AuthPrimaryButton>
            </Form>
        </div>
        <template #footer>
            <Link
                href="/login"
                @before="rememberLoginEmail"
                class="inline-block cursor-pointer text-sm text-gray-600 transition-colors select-none hover:text-gray-800 hover:underline dark:text-muted-foreground dark:hover:text-foreground"
            >
                Voltar para o login
            </Link>
        </template>
    </AuthSplitLayout>
</template>
