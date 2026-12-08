<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AppInlineNotice from '@/components/AppInlineNotice.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Link } from '@inertiajs/vue3';
import logoUrl from '../../../img/icon-logo.png';
import { Form, Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps<{
    token: string;
    email: string;
    tokenValid: boolean;
}>();

const password = ref('');
const passwordConfirmation = ref('');
const hasPasswordConfirmation = computed(() => passwordConfirmation.value.length > 0);
const passwordsMatch = computed(
    () => password.value.length > 0
        && hasPasswordConfirmation.value
        && password.value === passwordConfirmation.value,
);
</script>

<template>
    <div class="flex min-h-svh items-center justify-center bg-gradient-to-br from-amber-50 to-orange-50 p-4 dark:bg-none dark:bg-background">
        <Head title="Redefinir senha" />

        <main class="w-full max-w-md rounded-2xl border border-orange-100 bg-white p-5 shadow-2xl shadow-orange-500/10 dark:border-border dark:bg-card sm:p-8">
            <Link href="/login" class="mb-6 flex items-center justify-center gap-3 text-orange-600">
                <img :src="logoUrl" alt="MEU NEGÓCIO" class="h-14 w-14" />
                <span class="text-xl font-bold">MEU NEGÓCIO</span>
            </Link>

            <div class="mb-6 text-center">
                <h1 class="text-2xl font-bold text-gray-800 dark:text-foreground">Redefinir senha</h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-muted-foreground">
                    {{ tokenValid ? 'Informe e confirme sua nova senha abaixo' : 'Não foi possível validar este link' }}
                </p>
            </div>

            <div v-if="!tokenValid" class="space-y-5">
                <AppInlineNotice
                    variant="error"
                    title="Link inválido ou expirado"
                    message="Este link já foi usado ou venceu o prazo de 24 horas. Solicite um novo link para continuar."
                    :dismissible="false"
                />

                <Link href="/login" class="block cursor-pointer text-center text-sm font-normal text-gray-600 transition-colors hover:text-gray-800 hover:underline dark:text-muted-foreground dark:hover:text-foreground">
                    Voltar para o login
                </Link>
            </div>

            <Form
                v-else
                action="/reset-password"
                method="post"
                :transform="(data) => ({ ...data, token, email })"
                :reset-on-success="['password', 'password_confirmation']"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-6">
                <section
                    id="password-guidance"
                    aria-labelledby="password-guidance-title"
                    class="rounded-lg border border-orange-200 bg-orange-50 p-3 text-sm text-gray-700 dark:border-border dark:bg-muted dark:text-muted-foreground"
                >
                    <h2 id="password-guidance-title" class="font-semibold text-gray-800 dark:text-foreground">
                        Como escolher sua nova senha
                    </h2>
                    <p class="mt-1">Para ser válida, a senha deve ter pelo menos 8 caracteres e ser igual nos dois campos.</p>
                    <p class="mt-3 font-medium">Para maior segurança, recomendamos:</p>
                    <ul class="mt-1 list-disc space-y-1 pl-5">
                        <li>Usar 12 ou mais caracteres, ou uma frase longa com palavras sem relação entre si.</li>
                        <li>Combinar letras maiúsculas e minúsculas, números e símbolos.</li>
                        <li>Não usar nomes, datas de nascimento ou sequências como “12345678”.</li>
                        <li>Criar uma senha exclusiva, diferente das usadas em outros serviços.</li>
                    </ul>
                </section>

                <div class="grid gap-2">
                    <Label for="password">Nova senha</Label>
                    <Input
                        id="password"
                        type="password"
                        name="password"
                        v-model="password"
                        autocomplete="new-password"
                        aria-describedby="password-guidance"
                        class="mt-1 block w-full"
                        autofocus
                        placeholder="Nova senha"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">
                        Confirmar nova senha
                    </Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        v-model="passwordConfirmation"
                        autocomplete="new-password"
                        class="mt-1 block w-full"
                        placeholder="Confirme a nova senha"
                    />
                    <InputError :message="errors.password_confirmation" />
                    <p
                        v-if="hasPasswordConfirmation"
                        class="text-sm font-medium"
                        :class="passwordsMatch ? 'text-green-600' : 'text-red-600'"
                        role="status"
                    >
                        {{ passwordsMatch ? 'As senhas são iguais.' : 'As senhas não são iguais.' }}
                    </p>
                </div>

                <Button
                    type="submit"
                    class="mt-4 w-full"
                    :disabled="processing || !passwordsMatch"
                    data-test="reset-password-button"
                >
                    <Spinner v-if="processing" />
                    Redefinir senha
                </Button>
                </div>
            </Form>
        </main>
    </div>
</template>
