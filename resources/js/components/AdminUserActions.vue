<script setup lang="ts">
import { Check, KeyRound, LoaderCircle, Pencil, Trash2, UnlockKeyhole, X } from 'lucide-vue-next';
import AppTooltip from '@/components/AppTooltip.vue';

defineProps<{
    user: { id: number; role: string; is_master_admin: boolean };
    editingUserId: number | null;
    resettingUserId: number | null;
    isSavingEdit: boolean;
}>();

const emit = defineEmits<{
    edit: [];
    cancel: [];
    save: [];
    reset: [];
    unlock: [];
    delete: [];
}>();
</script>

<template>
    <div>
        <template v-if="editingUserId === user.id">
            <AppTooltip content="Descartar as alterações" side="top">
                <button type="button" aria-label="Cancelar edição" class="flex size-11 cursor-pointer items-center justify-center rounded-lg border border-gray-300 text-gray-700 transition hover:bg-gray-50 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60 dark:border-border dark:text-foreground dark:hover:bg-muted" :disabled="isSavingEdit" @click="emit('cancel')">
                    <X class="h-4 w-4" aria-hidden="true" />
                </button>
            </AppTooltip>
            <AppTooltip content="Salvar nome e e-mail" side="top">
                <button type="button" :aria-label="isSavingEdit ? 'Salvando alterações' : 'Salvar alterações'" :aria-busy="isSavingEdit" class="flex size-11 cursor-pointer items-center justify-center rounded-lg bg-primary text-white transition hover:opacity-90 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60" :disabled="isSavingEdit" @click="emit('save')">
                    <LoaderCircle v-if="isSavingEdit" class="h-4 w-4 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                    <Check v-else class="h-4 w-4" aria-hidden="true" />
                </button>
            </AppTooltip>
        </template>
        <template v-else>
            <AppTooltip :content="editingUserId !== null ? 'Termine a edição atual antes de editar outro acesso.' : 'Editar nome e e-mail do acesso'" side="top">
                <span v-if="editingUserId !== null" tabindex="0" aria-label="Editar acesso indisponível">
                    <button type="button" aria-label="Editar acesso" disabled class="flex size-11 cursor-not-allowed items-center justify-center rounded-lg border border-gray-300 text-gray-700 opacity-60 dark:border-border dark:text-foreground">
                        <Pencil class="h-4 w-4" aria-hidden="true" />
                    </button>
                </span>
                <button v-else type="button" aria-label="Editar acesso" class="flex size-11 cursor-pointer items-center justify-center rounded-lg border border-gray-300 text-gray-700 transition hover:bg-gray-50 active:scale-[0.99] dark:border-border dark:text-foreground dark:hover:bg-muted" @click="emit('edit')">
                    <Pencil class="h-4 w-4" aria-hidden="true" />
                </button>
            </AppTooltip>
            <AppTooltip :content="user.role === 'root' ? 'Não é permitido redefinir a senha de um administrador.' : 'Gerar uma nova senha para este acesso'" side="top">
                <span v-if="user.role === 'root' || resettingUserId === user.id" tabindex="0" :aria-label="resettingUserId === user.id ? 'Gerando nova senha' : 'Redefinição de senha indisponível'" :aria-busy="resettingUserId === user.id">
                    <button type="button" :aria-label="resettingUserId === user.id ? 'Gerando nova senha' : 'Resetar senha'" :aria-busy="resettingUserId === user.id" class="flex size-11 cursor-not-allowed items-center justify-center rounded-lg border border-blue-200 text-blue-700 opacity-60 dark:border-blue-400/40 dark:text-blue-200" disabled>
                        <LoaderCircle v-if="resettingUserId === user.id" class="h-4 w-4 animate-spin motion-reduce:animate-none" aria-hidden="true" />
                        <KeyRound v-else class="h-4 w-4" aria-hidden="true" />
                    </button>
                </span>
                <button v-else type="button" aria-label="Resetar senha" class="flex size-11 cursor-pointer items-center justify-center rounded-lg border border-blue-200 text-blue-700 transition hover:bg-blue-50 active:scale-[0.99] dark:border-blue-400/40 dark:text-blue-200 dark:hover:bg-blue-500/10" @click="emit('reset')">
                    <KeyRound class="h-4 w-4" aria-hidden="true" />
                </button>
            </AppTooltip>
            <AppTooltip content="Desbloquear tentativas de login" side="top">
                <button type="button" aria-label="Desbloquear login" class="flex size-11 cursor-pointer items-center justify-center rounded-lg border border-amber-200 text-amber-700 transition hover:bg-amber-100 active:scale-[0.99] dark:border-amber-500/50 dark:text-amber-200 dark:hover:bg-amber-500/10" @click="emit('unlock')">
                    <UnlockKeyhole class="h-4 w-4" aria-hidden="true" />
                </button>
            </AppTooltip>
            <AppTooltip :content="user.is_master_admin ? 'O administrador master não pode ser excluído.' : 'Excluir este acesso e os dados associados'" side="top">
                <span v-if="user.is_master_admin" tabindex="0" aria-label="Exclusão de acesso indisponível">
                    <button type="button" aria-label="Excluir acesso" disabled class="flex size-11 cursor-not-allowed items-center justify-center rounded-lg border border-red-200 text-red-700 opacity-60 dark:border-red-500/40 dark:text-red-300">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                    </button>
                </span>
                <button v-else type="button" aria-label="Excluir acesso" class="flex size-11 cursor-pointer items-center justify-center rounded-lg border border-red-200 text-red-700 transition hover:bg-red-50 active:scale-[0.99] dark:border-red-500/40 dark:text-red-300 dark:hover:bg-red-500/10" @click="emit('delete')">
                    <Trash2 class="h-4 w-4" aria-hidden="true" />
                </button>
            </AppTooltip>
        </template>
    </div>
</template>
