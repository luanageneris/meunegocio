<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AuthInput from '@/components/AuthInput.vue';
import AuthPrimaryButton from '@/components/AuthPrimaryButton.vue';
import { Spinner } from '@/components/ui/spinner';
import { Form, Head, Link } from '@inertiajs/vue3';
import logoUrl from '../../../img/icon-logo.svg';
import { computed, ref } from 'vue';

defineProps<{
    status?: string;
    submittedEmail?: string;
    serviceError?: string;
}>();

const email = ref('');
const validEmail = computed(() => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()));
</script>

<template>
    <div class="flex min-h-svh items-center justify-center bg-gradient-to-br from-amber-50 to-orange-50 p-4 dark:bg-none dark:bg-background">
        <Head title="Recuperar acesso" />

        <div class="w-full max-w-md">
            <Link href="/login" class="mb-4 flex items-center justify-center gap-3 text-orange-600 md:mb-8">
                <img :src="logoUrl" alt="MEU NEGÓCIO" class="h-16 w-16 shrink-0" />
                <span class="text-2xl font-bold">MEU NEGÓCIO</span>
            </Link>

            <main class="rounded-2xl border border-orange-100 bg-white p-5 shadow-2xl shadow-orange-500/10 dark:border-border dark:bg-card sm:p-8">
                <div class="mb-6 text-center">
                    <h1 class="text-2xl font-bold text-gray-800 dark:text-foreground">Recuperar acesso</h1>
                    <p class="mt-1 text-sm text-gray-600 dark:text-muted-foreground">
                        Informe seu e-mail para receber um link de recuperação
                    </p>
                </div>

                <div v-if="status" class="mb-5 rounded-lg border border-green-300 bg-green-50 p-3 text-sm font-medium text-green-700">
                    {{ status }}
                    <span v-if="submittedEmail" class="mt-1 block font-semibold">{{ submittedEmail }}</span>
                </div>

                <div
                    v-if="serviceError"
                    role="alert"
                    class="mb-5 rounded-lg border border-red-300 bg-red-50 p-3 text-sm font-medium text-red-700 dark:border-red-200/20 dark:bg-red-700/10 dark:text-red-300"
                >
                    {{ serviceError }}
                </div>

                <div class="space-y-6">
                    <Form
                        action="/forgot-password"
                        method="post"
                        :reset-on-success="['email']"
                        @success="email = ''"
                        v-slot="{ errors, processing }"
                    >
                        <div class="grid gap-2">
                            <AuthInput
                                id="email"
                                type="email"
                                name="email"
                                v-model="email"
                                aria-label="E-mail"
                                required
                                autocomplete="email"
                                autofocus
                                placeholder="seu@email.com"
                            />
                            <InputError :message="errors.email" />
                        </div>

                        <AuthPrimaryButton
                            type="submit"
                            class="mt-3"
                            :disabled="processing || !validEmail"
                            data-test="email-password-reset-link-button"
                        >
                            <Spinner v-if="processing" />
                            Enviar link de recuperação
                        </AuthPrimaryButton>
                    </Form>

                    <Link href="/login" class="block text-center text-sm font-semibold text-orange-600 hover:text-orange-700">
                        Voltar para o login
                    </Link>
                </div>
            </main>
        </div>
    </div>
</template>
