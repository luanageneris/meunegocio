<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { useAuth } from '@/composables/useAuth';
import { useToast } from '@/composables/useToast';
import { usePrivacy } from '@/composables/usePrivacy';
import { fetchWithCsrf } from '@/utils/csrf';
import AuthInput from '@/components/AuthInput.vue';
import AuthPrimaryButton from '@/components/AuthPrimaryButton.vue';
import AppTooltip from '@/components/AppTooltip.vue';
import Sidebar from '@/components/Sidebar.vue';
import FixedPageHeaderTitle from '@/components/FixedPageHeaderTitle.vue';
import { Skeleton } from '@/components/ui/skeleton';
import SensitiveValue from '@/components/SensitiveValue.vue';
import Footer from '@/components/Footer.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const auth = useAuth();
const toast = useToast();
const { isPrivacyMode } = usePrivacy();
const users = ref<any[]>([]);
const isLoading = ref(true);
const usersError = ref('');
const loadController = new AbortController();
const isSubmitting = ref(false);
const resettingUserId = ref<number | null>(null);
const generatedPassword = ref<null | { userName: string; userEmail: string; password: string }>(null);
const copyPasswordFeedback = ref('');
const showResetPasswordModal = ref(false);
const pendingResetUser = ref<any | null>(null);
const pendingDeleteUser = ref<{ id: number; name: string; email: string } | null>(null);
const isDeletingUser = ref(false);
const editingUserId = ref<number | null>(null);
const isSavingEdit = ref(false);
const editForm = ref({ name: '', email: '' });
const usersSection = ref<HTMLElement | null>(null);
const showPassword = ref(false);
const showCreateForm = ref(false);
const form = ref({
    name: '',
    email: '',
    password: '',
    role: 'owner',
});

const masterEmail = 'admin@meunegocio.cloud';
const currentUserEmail = computed(() => auth.user.value?.email?.toLowerCase() ?? '');

const isFormValid = computed(() => {
    return form.value.name.trim() !== '' && form.value.email.trim() !== '' && form.value.password.trim() !== '';
});

const resetCreateForm = () => {
    form.value = { name: '', email: '', password: '', role: 'owner' };
    showPassword.value = false;
};

const cancelCreateUser = async () => {
    if (isSubmitting.value) return;

    resetCreateForm();
    showCreateForm.value = false;
    await nextTick();
    document.getElementById('open-create-access')?.focus();
};

const formatDate = (value: string | null) => {
    if (!value) return 'Nunca';

    const dateValue = new Date(value);
    if (Number.isNaN(dateValue.getTime())) return 'Nunca';

    return dateValue.toLocaleString('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
};

const startEditingUser = async (user: { id: number; name: string; email: string }) => {
    editingUserId.value = user.id;
    editForm.value = { name: user.name, email: user.email };
    await nextTick();

    if (editingUserId.value !== user.id) return;
    const inputs = usersSection.value?.querySelectorAll<HTMLInputElement>('[data-edit-name]');
    const input = inputs && Array.from(inputs).find((element) => element.getClientRects().length > 0);
    if (input) {
        input.focus();
        input.setSelectionRange(input.value.length, input.value.length);
    }
};

const cancelEditingUser = () => {
    if (isSavingEdit.value) return;
    editingUserId.value = null;
    editForm.value = { name: '', email: '' };
};

const handleEditEscape = (event: KeyboardEvent, userId: number) => {
    if (editingUserId.value !== userId) return;
    event.preventDefault();
    cancelEditingUser();
};

const saveUser = async () => {
    if (editingUserId.value === null || isSavingEdit.value) return;
    if (!editForm.value.name.trim() || !editForm.value.email.trim()) {
        toast.error('Dados incompletos', { description: 'Preencha nome e e-mail.' });
        return;
    }

    const user = users.value.find((item) => item.id === editingUserId.value);
    if (!user) {
        toast.error('Erro ao atualizar acesso', { description: 'Usuário não encontrado. Atualize a página e tente novamente.' });
        return;
    }

    if (
        editForm.value.name.trim() === user.name.trim()
        && editForm.value.email.trim().toLowerCase() === user.email.trim().toLowerCase()
    ) {
        cancelEditingUser();
        toast.success('Nenhuma alteração para aplicar');
        return;
    }

    isSavingEdit.value = true;
    try {
        const response = await fetchWithCsrf(`/api/admin/users/${editingUserId.value}`, {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ name: editForm.value.name.trim(), email: editForm.value.email.trim() }),
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(payload.errors?.name?.[0] || payload.errors?.email?.[0] || payload.message || 'Não foi possível atualizar o acesso.');
        }

        const updatedUser = users.value.find((item) => item.id === editingUserId.value);
        if (updatedUser) {
            if (generatedPassword.value?.userEmail === updatedUser.email) generatedPassword.value = null;
            Object.assign(updatedUser, payload.data);
        } else {
            await fetchUsers();
        }
        editingUserId.value = null;
        editForm.value = { name: '', email: '' };
        toast.success('Acesso atualizado com sucesso');
    } catch (error: unknown) {
        toast.error('Erro ao atualizar acesso', {
            description: error instanceof Error ? error.message : 'Tente novamente em instantes.',
        });
    } finally {
        isSavingEdit.value = false;
    }
};

const fetchUsers = async () => {
    isLoading.value = true;
    usersError.value = '';

    try {
        const response = await fetch('/api/admin/users', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
            },
            signal: loadController.signal,
        });

        if (!response.ok) {
            throw new Error(`Não foi possível carregar os usuários (HTTP ${response.status}).`);
        }

        const payload = await response.json();
        if (!Array.isArray(payload.data)) {
            throw new Error('Resposta inválida ao carregar os usuários.');
        }
        users.value = payload.data;
    } catch (error: unknown) {
        if (loadController.signal.aborted) return;
        console.error('Erro ao carregar usuários:', error);
        usersError.value = 'Não foi possível carregar os usuários.';
    } finally {
        isLoading.value = false;
    }
};

const createUser = async () => {
    if (!form.value.name.trim() || !form.value.email.trim() || !form.value.password.trim()) {
        toast.error('Dados incompletos', {
            description: 'Preencha nome, e-mail e senha para criar o acesso.',
        });
        return;
    }

    isSubmitting.value = true;

    try {
        const response = await fetchWithCsrf('/api/admin/users', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                name: form.value.name.trim(),
                email: form.value.email.trim(),
                password: form.value.password,
                role: form.value.role,
            }),
        });

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(payload.message || 'Não foi possível criar o acesso.');
        }

        resetCreateForm();
        toast.success('Acesso criado com sucesso');
        await fetchUsers();
    } catch (error: any) {
        toast.error('Erro ao criar acesso', {
            description: error?.message || 'Tente novamente em instantes.',
        });
    } finally {
        isSubmitting.value = false;
    }
};

const unlockLoginAttempts = async (userEmail: string) => {
    try {
        const response = await fetchWithCsrf('/api/auth/login-attempts/unlock', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                email: userEmail,
            }),
        });

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(payload.message || 'Não foi possível desbloquear as tentativas de login.');
        }

        toast.success('Tentativas de login desbloqueadas', {
            description: 'O acesso foi liberado.',
        });
    } catch (error: any) {
        toast.error('Erro ao desbloquear login', {
            description: error?.message || 'Tente novamente em instantes.',
        });
    }
};

const openResetPasswordModal = (user: any) => {
    pendingResetUser.value = user;
    showResetPasswordModal.value = true;
};

const closeResetPasswordModal = () => {
    if (resettingUserId.value) return;

    showResetPasswordModal.value = false;
    pendingResetUser.value = null;
};

const handleResetPasswordModalOpenChange = (isOpen: boolean) => {
    if (isOpen) {
        showResetPasswordModal.value = true;
        return;
    }

    closeResetPasswordModal();
};

const resetUserPassword = async () => {
    if (!pendingResetUser.value) return;

    const user = pendingResetUser.value;
    resettingUserId.value = user.id;

    try {
        const response = await fetchWithCsrf(`/api/admin/users/${user.id}/reset-password`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
        });

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(payload.message || 'Não foi possível resetar a senha do usuário.');
        }

        generatedPassword.value = {
            userName: user.name,
            userEmail: user.email,
            password: payload?.data?.new_password || '',
        };
        copyPasswordFeedback.value = '';
        showResetPasswordModal.value = false;
        pendingResetUser.value = null;

        toast.success('Senha redefinida com sucesso', {
            description: 'Uma nova senha foi gerada.',
        });
    } catch (error: any) {
        toast.error('Erro ao redefinir senha', {
            description: error?.message || 'Tente novamente em instantes.',
        });
    } finally {
        resettingUserId.value = null;
    }
};

const closeDeleteUserModal = () => {
    if (!isDeletingUser.value) pendingDeleteUser.value = null;
};

const deleteUser = async () => {
    if (!pendingDeleteUser.value || isDeletingUser.value) return;

    isDeletingUser.value = true;
    try {
        const response = await fetchWithCsrf(`/api/admin/users/${pendingDeleteUser.value.id}`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(payload.message || 'Não foi possível excluir o acesso.');
        }

        pendingDeleteUser.value = null;
        generatedPassword.value = null;
        toast.success('Acesso excluído com sucesso');
        await fetchUsers();
    } catch (error: unknown) {
        toast.error('Erro ao excluir acesso', {
            description: error instanceof Error ? error.message : 'Tente novamente em instantes.',
        });
    } finally {
        isDeletingUser.value = false;
    }
};

const copyGeneratedPassword = async () => {
    if (!generatedPassword.value?.password) return;

    try {
        await navigator.clipboard.writeText(generatedPassword.value.password);
        copyPasswordFeedback.value = 'Senha copiada para a área de transferência.';
    } catch {
        copyPasswordFeedback.value = 'Não foi possível copiar automaticamente. Copie manualmente a senha exibida.';
    }
};

onMounted(async () => {
    await auth.fetchCurrentUser();

    if (loadController.signal.aborted) return;

    if (!auth.isAuthenticated.value) {
        window.location.href = '/login';
        return;
    }

    if (currentUserEmail.value !== masterEmail) {
        window.location.href = '/dashboard';
        return;
    }

    fetchUsers();
});

onUnmounted(() => loadController.abort());
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-amber-50 to-orange-100 dark:bg-background dark:bg-none flex flex-col overflow-x-hidden">
        <Head title="Controle de Acesso - MEU NEGÓCIO" />

        <Sidebar active-route="admin-usuarios" />

        <div class="admin-page-content admin-users-page flex-1 min-w-0 lg:ml-64 transition-all duration-300 overflow-x-hidden flex flex-col">
            <FixedPageHeaderTitle
                title="Controle de Acesso"
                subtitle="Gerencie usuários, credenciais e controle de acesso do sistema"
            />

            <main class="w-full min-w-0 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-2 pb-8 flex-1 overflow-x-hidden">
                <div class="grid gap-6 2xl:grid-cols-[420px,minmax(0,1fr)]">
                    <section class="overflow-hidden rounded-xl border border-blue-200/70 bg-white p-3 not-dark:shadow-lg sm:p-6 dark:border-border dark:bg-card dark:shadow-none">
                        <div>
                            <p class="text-xs uppercase tracking-wide text-orange-500 dark:text-amber-300 font-semibold">NOVO CADASTRO</p>
                            <h2 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-foreground">Formulário de criação de acesso</h2>
                        </div>

                        <div
                            class="create-disclosure"
                            :class="{ 'is-expanded': !showCreateForm }"
                            :aria-hidden="showCreateForm"
                            :inert="showCreateForm"
                        >
                            <div class="min-h-0 overflow-hidden">
                                <AuthPrimaryButton
                                    id="open-create-access"
                                    class="mt-4 sm:max-w-64"
                                    aria-controls="create-access-form"
                                    :aria-expanded="showCreateForm"
                                    @click="showCreateForm = true"
                                >
                                    <Plus aria-hidden="true" />
                                    Novo cadastro
                                </AuthPrimaryButton>
                            </div>
                        </div>

                        <div
                            id="create-access-form"
                            class="create-disclosure"
                            :class="{ 'is-expanded': showCreateForm }"
                            :aria-hidden="!showCreateForm"
                            :inert="!showCreateForm"
                        >
                            <div class="min-h-0 overflow-hidden">
                                <div class="mt-4 sm:mt-5 space-y-2 md:space-y-4 lg:space-y-0 lg:grid lg:grid-cols-10 lg:gap-3 2xl:block 2xl:space-y-4">
                                    <div class="lg:col-span-2">
                                        <label for="access-name" class="mb-1 block text-sm font-medium text-gray-700 dark:text-foreground">Nome</label>
                                        <AuthInput id="access-name" v-model="form.name" type="text" autocomplete="off" placeholder="Ex: Maria Souza" />
                                    </div>

                                    <div class="lg:col-span-3">
                                        <label for="access-email" class="mb-1 block text-sm font-medium text-gray-700 dark:text-foreground">E-mail</label>
                                        <AuthInput id="access-email" v-model="form.email" :type="isPrivacyMode ? 'password' : 'email'" inputmode="email" autocomplete="off" placeholder="nome@empresa.com" />
                                    </div>

                                    <div class="lg:col-span-2">
                                        <label for="access-password" class="mb-1 block text-sm font-medium text-gray-700 dark:text-foreground">Senha</label>
                                        <div class="relative">
                                            <AuthInput
                                                id="access-password"
                                                v-model="form.password"
                                                :type="showPassword ? 'text' : 'password'"
                                                class="pr-10"
                                                placeholder="Mínimo 8 caracteres"
                                            />
                                            <button
                                                type="button"
                                                @click="showPassword = !showPassword"
                                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 dark:text-muted-foreground hover:text-gray-700 dark:hover:text-foreground transition cursor-pointer"
                                                :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'"
                                            >
                                                <svg v-if="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                                <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex items-end gap-2 pt-2 lg:col-span-3 lg:pt-0 2xl:pt-2">
                                        <button
                                            type="button"
                                            :disabled="isSubmitting"
                                            @click="cancelCreateUser"
                                            class="flex-1 basis-0 rounded-xl border border-gray-300 px-4 py-2.5 font-semibold text-gray-700 transition hover:bg-gray-50 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60 md:py-3 dark:border-border dark:text-foreground dark:hover:bg-muted"
                                        >
                                            Cancelar
                                        </button>
                                        <AuthPrimaryButton
                                            class="flex-1 basis-0"
                                            :disabled="isSubmitting || !isFormValid"
                                            @click="createUser"
                                        >
                                            {{ isSubmitting ? 'Criando...' : 'Criar' }}
                                        </AuthPrimaryButton>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section ref="usersSection" class="overflow-hidden rounded-xl border border-blue-200/70 bg-white p-3 not-dark:shadow-lg sm:p-6 dark:border-border dark:bg-card dark:shadow-none">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs uppercase tracking-wide text-orange-500 dark:text-amber-300 font-semibold">Acessos cadastrados</p>
                                <h2 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-foreground">Usuários cadastrados</h2>
                            </div>
                            <Skeleton v-if="isLoading" class="h-6 w-20 motion-reduce:animate-none" aria-hidden="true" />
                            <span v-else-if="!usersError" class="rounded-full bg-orange-100 dark:bg-amber-500/20 px-3 py-1 text-xs font-semibold text-orange-700 dark:text-amber-200">
                                {{ users.length }} usuários
                            </span>
                        </div>

                        <div
                            v-if="generatedPassword"
                            class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200"
                        >
                            <p class="font-semibold">Nova senha gerada para {{ generatedPassword.userName }} (<SensitiveValue :value="generatedPassword.userEmail" />).</p>
                            <p class="mt-1">Senha temporária: <span class="font-mono tracking-wide">{{ generatedPassword.password }}</span></p>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    class="rounded-lg border border-emerald-300 px-3 cursor-pointer py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-500/40 dark:text-emerald-200 dark:hover:bg-emerald-500/20"
                                    @click="copyGeneratedPassword"
                                >
                                    Copiar senha
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg border border-transparent cursor-pointer px-3 py-1.5 text-xs font-semibold text-emerald-800 underline underline-offset-2 transition hover:text-emerald-950 dark:text-emerald-200 dark:hover:text-emerald-100"
                                    @click="generatedPassword = null; copyPasswordFeedback = ''"
                                >
                                    Ocultar
                                </button>
                            </div>
                            <p v-if="copyPasswordFeedback" class="mt-2 text-xs text-emerald-800 dark:text-emerald-200">
                                {{ copyPasswordFeedback }}
                            </p>
                        </div>

                        <div v-if="isLoading" class="mt-6" role="status">
                            <span class="sr-only">Carregando usuários...</span>
                            <div class="hidden space-y-3 rounded-xl border border-amber-100 p-4 dark:border-border 2xl:block" aria-hidden="true">
                                <div v-for="row in 4" :key="row" class="grid grid-cols-5 gap-4 py-2">
                                    <Skeleton v-for="cell in 5" :key="cell" class="h-4 w-full motion-reduce:animate-none" />
                                </div>
                            </div>
                            <div class="space-y-3 2xl:hidden" aria-hidden="true">
                                <div v-for="card in 3" :key="card" class="space-y-3 rounded-lg border border-slate-200 p-4 dark:border-slate-600/70">
                                    <Skeleton class="h-5 w-1/2 motion-reduce:animate-none" />
                                    <Skeleton class="h-4 w-3/4 motion-reduce:animate-none" />
                                    <Skeleton class="h-4 w-2/3 motion-reduce:animate-none" />
                                    <div class="flex gap-2 pt-1">
                                        <Skeleton v-for="button in 3" :key="button" class="h-8 flex-1 motion-reduce:animate-none" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else-if="usersError" class="mt-6 text-sm text-red-700 dark:text-red-300" role="alert">
                            {{ usersError }}
                            <button type="button" class="ml-2 underline cursor-pointer" @click="fetchUsers">Tentar novamente</button>
                        </div>

                        <div v-else class="mt-6 space-y-4">
                            <!-- Desktop: Table -->
                            <div class="hidden 2xl:block overflow-x-auto rounded-xl border border-amber-100 dark:border-border">
                                <table class="min-w-full divide-y divide-amber-100 dark:divide-border text-left text-sm">
                                    <thead class="bg-amber-50 dark:bg-muted">
                                        <tr>
                                            <th class="px-4 py-3 font-semibold text-gray-800 dark:text-slate-200">Nome</th>
                                            <th class="px-4 py-3 font-semibold text-gray-800 dark:text-slate-200">E-mail</th>
                                            <th class="px-4 py-3 font-semibold text-gray-800 dark:text-slate-200">Perfil</th>
                                            <th class="px-4 py-3 font-semibold text-gray-800 dark:text-slate-200">Última autenticação</th>
                                            <th class="px-4 py-3 font-semibold text-right text-gray-800 dark:text-slate-200">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-amber-100 dark:divide-border bg-white dark:bg-card">
                                        <tr v-for="user in users" :key="user.id" class="align-top" @keydown.esc="handleEditEscape($event, user.id)">
                                            <td class="px-4 py-3 font-medium text-gray-800 dark:text-slate-100">
                                                <AuthInput
                                                    v-if="editingUserId === user.id"
                                                    v-model="editForm.name"
                                                    data-edit-name
                                                    aria-label="Nome"
                                                    :disabled="isSavingEdit"
                                                    @keydown.enter.prevent="saveUser"
                                                />
                                                <span v-else>{{ user.name }}</span>
                                                <span v-if="user.is_master_admin" class="ml-2 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] uppercase text-emerald-700">Master</span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-slate-300">
                                                <AuthInput
                                                    v-if="editingUserId === user.id && !user.is_master_admin"
                                                    v-model="editForm.email"
                                                    type="email"
                                                    inputmode="email"
                                                    autocomplete="off"
                                                    aria-label="E-mail"
                                                    :disabled="isSavingEdit"
                                                    @keydown.enter.prevent="saveUser"
                                                />
                                                <SensitiveValue v-else :value="user.email" />
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="rounded-full bg-slate-100 dark:bg-muted px-2 py-1 text-xs uppercase text-gray-700 dark:text-foreground">{{ user.role === 'root' ? 'Administrador' : 'Proprietário' }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-slate-300">{{ formatDate(user.last_login_at) }}</td>
                                            <td class="px-4 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <template v-if="editingUserId === user.id">
                                                        <button type="button" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 active:scale-[0.99] disabled:opacity-60 dark:border-border dark:text-foreground dark:hover:bg-muted" :disabled="isSavingEdit" @click="cancelEditingUser">Cancelar</button>
                                                        <button type="button" class="rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90 active:scale-[0.99] disabled:opacity-60" :disabled="isSavingEdit" @click="saveUser">{{ isSavingEdit ? 'Salvando...' : 'Salvar' }}</button>
                                                    </template>
                                                    <template v-else>
                                                    <button
                                                        type="button"
                                                        class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 active:scale-[0.99] disabled:opacity-60 dark:border-border dark:text-foreground dark:hover:bg-muted"
                                                        :disabled="editingUserId !== null"
                                                        @click="startEditingUser(user)"
                                                    >
                                                        Editar
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="rounded-lg border border-blue-200 dark:border-blue-400/40 px-3 py-1.5 text-xs font-semibold text-blue-700 dark:text-blue-200 transition hover:bg-blue-50 dark:hover:bg-blue-500/10 disabled:cursor-not-allowed disabled:opacity-60 cursor-pointer disabled:cursor-not-allowed"
                                                        :disabled="user.role === 'root' || resettingUserId === user.id"
                                                        :title="user.role === 'root' ? 'Não é permitido redefinir a senha de um usuário root.' : undefined"
                                                        @click="openResetPasswordModal(user)"
                                                    >
                                                        {{ resettingUserId === user.id ? 'Gerando senha...' : 'Resetar senha' }}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="rounded-lg border border-amber-200 dark:border-amber-500/50 px-3 py-1.5 text-xs font-semibold text-amber-700 dark:text-amber-200 transition hover:bg-amber-100 dark:hover:bg-amber-500/10 cursor-pointer"
                                                        @click="unlockLoginAttempts(user.email)"
                                                    >
                                                        Desbloquear login
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-50 active:scale-[0.99] cursor-pointer disabled:cursor-not-allowed disabled:opacity-60 dark:border-red-500/40 dark:text-red-300 dark:hover:bg-red-500/10"
                                                        :disabled="user.is_master_admin"
                                                        @click="pendingDeleteUser = user"
                                                    >
                                                        Excluir
                                                    </button>
                                                    </template>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr v-if="users.length === 0">
                                            <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-slate-400">
                                                Nenhum usuário cadastrado até o momento.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Mobile: Cards -->
                            <div class="2xl:hidden space-y-3">
                                <div v-if="users.length === 0" class="text-center py-6 text-sm text-gray-500 dark:text-slate-400">
                                    Nenhum usuário cadastrado até o momento.
                                </div>
                                <div v-for="user in users" :key="user.id" class="rounded-lg border not-dark:border-slate-200 dark:border-slate-600/70 not-dark:bg-white dark:bg-card p-4 transition duration-200 not-dark:hover:border-slate-300 hover:shadow-sm dark:hover:border-slate-400/70" @keydown.esc="handleEditEscape($event, user.id)">
                                    <div class="flex items-start justify-between gap-2 mb-3">
                                        <div class="min-w-0 flex-1">
                                            <AuthInput
                                                v-if="editingUserId === user.id"
                                                v-model="editForm.name"
                                                data-edit-name
                                                aria-label="Nome"
                                                :disabled="isSavingEdit"
                                                @keydown.enter.prevent="saveUser"
                                            />
                                            <p v-else class="text-sm font-semibold text-gray-900 dark:text-slate-100">{{ user.name }}</p>
                                        </div>
                                        <span class="rounded-full bg-slate-100 dark:bg-secondary px-2 py-1 text-xs uppercase text-gray-700 dark:text-foreground whitespace-nowrap">{{ user.role === 'root' ? 'Administrador' : 'Proprietário' }}</span>
                                    </div>
                                    <div class="space-y-2 mb-3 text-sm">
                                        <label v-if="editingUserId === user.id && !user.is_master_admin" class="block text-gray-600 dark:text-slate-300">
                                            <span class="mb-1 block font-medium text-gray-700 dark:text-slate-200">E-mail</span>
                                            <AuthInput v-model="editForm.email" type="email" inputmode="email" autocomplete="off" :disabled="isSavingEdit" @keydown.enter.prevent="saveUser" />
                                        </label>
                                        <p v-else class="text-gray-600 dark:text-slate-300">
                                            <span class="font-medium text-gray-700 dark:text-slate-200">E-mail:</span> <SensitiveValue :value="user.email" />
                                        </p>
                                        <p class="text-gray-600 dark:text-slate-300">
                                            <span class="font-medium text-gray-700 dark:text-slate-200">Última autenticação:</span> {{ formatDate(user.last_login_at) }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <template v-if="editingUserId === user.id">
                                            <AppTooltip content="Descartar as alterações" side="top">
                                                <button type="button" class="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 active:scale-[0.99] disabled:opacity-60 dark:border-border dark:text-foreground dark:hover:bg-muted" :disabled="isSavingEdit" @click="cancelEditingUser">Cancelar</button>
                                            </AppTooltip>
                                            <AppTooltip content="Salvar nome e e-mail" side="top">
                                                <button type="button" class="flex-1 rounded-lg bg-primary px-3 py-2 text-xs font-semibold text-white transition hover:opacity-90 active:scale-[0.99] disabled:opacity-60" :disabled="isSavingEdit" @click="saveUser">{{ isSavingEdit ? 'Salvando...' : 'Salvar' }}</button>
                                            </AppTooltip>
                                        </template>
                                        <template v-else>
                                        <AppTooltip :content="editingUserId !== null ? 'Termine a edição atual antes de editar outro acesso.' : 'Editar nome e e-mail do acesso'" side="top">
                                            <span class="flex-1" :tabindex="editingUserId !== null ? 0 : undefined">
                                        <button
                                            type="button"
                                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 active:scale-[0.99] disabled:opacity-60 dark:border-border dark:text-foreground dark:hover:bg-muted"
                                            :disabled="editingUserId !== null"
                                            @click="startEditingUser(user)"
                                        >
                                            Editar
                                        </button>
                                            </span>
                                        </AppTooltip>
                                        <AppTooltip :content="user.role === 'root' ? 'Não é permitido redefinir a senha de um administrador.' : 'Gerar uma nova senha para este acesso'" side="top">
                                            <span class="flex-1" :tabindex="user.role === 'root' ? 0 : undefined">
                                        <button
                                            type="button"
                                            class="w-full rounded-lg border border-blue-200 dark:border-blue-400/40 px-3 py-2 text-xs font-semibold text-blue-700 dark:text-blue-200 transition hover:bg-blue-50 dark:hover:bg-blue-500/10 disabled:cursor-not-allowed disabled:opacity-60"
                                            :disabled="user.role === 'root' || resettingUserId === user.id"
                                            @click="openResetPasswordModal(user)"
                                        >
                                            {{ resettingUserId === user.id ? 'Gerando...' : 'Resetar' }}
                                        </button>
                                            </span>
                                        </AppTooltip>
                                        <AppTooltip content="Desbloquear tentativas de login" side="top">
                                        <button
                                            type="button"
                                            class="flex-1 rounded-lg border border-amber-200 dark:border-amber-500/50 px-3 py-2 text-xs font-semibold text-amber-700 dark:text-amber-200 transition hover:bg-amber-100 dark:hover:bg-amber-500/10 cursor-pointer"
                                            @click="unlockLoginAttempts(user.email)"
                                        >
                                            Desbloquear
                                        </button>
                                        </AppTooltip>
                                        <AppTooltip :content="user.is_master_admin ? 'O administrador master não pode ser excluído.' : 'Excluir este acesso e os dados associados'" side="top">
                                            <span class="flex-1" :tabindex="user.is_master_admin ? 0 : undefined">
                                        <button
                                            type="button"
                                            class="w-full rounded-lg border border-red-200 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-50 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60 dark:border-red-500/40 dark:text-red-300 dark:hover:bg-red-500/10"
                                            :disabled="user.is_master_admin"
                                            @click="pendingDeleteUser = user"
                                        >
                                            Excluir
                                        </button>
                                            </span>
                                        </AppTooltip>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </main>
            <Footer />
        </div>

        <Dialog :open="showResetPasswordModal" @update:open="handleResetPasswordModalOpenChange">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Confirmar redefinição de senha</DialogTitle>
                    <DialogDescription>
                        A senha atual será substituída por uma nova senha aleatória.
                        <span v-if="pendingResetUser">
                            Deseja continuar para o usuário {{ pendingResetUser.name }}?
                        </span>
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2 sm:justify-end">
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800 cursor-pointer disabled:cursor-not-allowed"
                        :disabled="!!resettingUserId"
                        @click="closeResetPasswordModal"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        class="rounded-lg bg-primary dark:bg-primary px-3 py-2 text-sm font-semibold text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-60 cursor-pointer disabled:cursor-not-allowed"
                        :disabled="!!resettingUserId"
                        @click="resetUserPassword"
                    >
                        {{ resettingUserId ? 'Gerando senha...' : 'Confirmar reset' }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog :open="!!pendingDeleteUser" @update:open="(open) => { if (!open) closeDeleteUserModal(); }">
            <DialogContent :show-close-button="false" class="sm:max-w-md" @escape-key-down="(event) => { if (isDeletingUser) event.preventDefault(); }" @interact-outside="(event) => { if (isDeletingUser) event.preventDefault(); }">
                <DialogHeader>
                    <DialogTitle>Excluir acesso permanentemente?</DialogTitle>
                    <DialogDescription>
                        O acesso de {{ pendingDeleteUser?.name }} (<SensitiveValue :value="pendingDeleteUser?.email ?? ''" />) será excluído.
                        As empresas das quais essa pessoa é proprietária, seus dados e os demais acessos vinculados também serão excluídos.
                        Esta ação não pode ser desfeita.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2 sm:justify-end">
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 active:scale-[0.99] dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-800 cursor-pointer disabled:cursor-not-allowed"
                        :disabled="isDeletingUser"
                        @click="closeDeleteUserModal"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        class="rounded-lg bg-red-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-red-800 active:scale-[0.99] cursor-pointer disabled:cursor-not-allowed disabled:opacity-60 dark:bg-red-700 dark:hover:bg-red-600"
                        :disabled="isDeletingUser"
                        @click="deleteUser"
                    >
                        {{ isDeletingUser ? 'Excluindo...' : 'Excluir permanentemente' }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>

<style scoped>
.create-disclosure {
    display: grid;
    grid-template-rows: minmax(0, 0fr);
    opacity: 0;
}

.create-disclosure.is-expanded {
    grid-template-rows: minmax(0, 1fr);
    opacity: 1;
}

@media (prefers-reduced-motion: no-preference) {
    .create-disclosure {
        transition: grid-template-rows 250ms ease, opacity 200ms ease;
    }
}
</style>
