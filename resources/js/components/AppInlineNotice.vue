<script setup lang="ts">
import {
    AlertCircle,
    AlertTriangle,
    CheckCircle,
    Info,
    X,
} from 'lucide-vue-next';
import { computed } from 'vue';

interface Props {
    title?: string;
    message: string;
    variant?: 'success' | 'error' | 'warning' | 'info';
    dismissible?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    title: '',
    variant: 'success',
    dismissible: true,
});

const emit = defineEmits<{
    dismiss: [];
}>();

const variantClasses = computed(() => {
    if (props.variant === 'error') {
        return {
            wrapper:
                'border-red-300 bg-red-50 dark:border-red-800 dark:bg-red-950',
            icon: 'text-red-600 dark:text-red-300',
            title: 'text-red-800 dark:text-red-100',
            message: 'text-red-700 dark:text-red-200',
            close: 'text-red-700 hover:bg-red-100 dark:text-red-200 dark:hover:bg-red-900',
        };
    }

    if (props.variant === 'warning') {
        return {
            wrapper:
                'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950',
            icon: 'text-amber-600 dark:text-amber-300',
            title: 'text-amber-800 dark:text-amber-100',
            message: 'text-amber-700 dark:text-amber-200',
            close: 'text-amber-700 hover:bg-amber-100 dark:text-amber-200 dark:hover:bg-amber-900',
        };
    }

    if (props.variant === 'info') {
        return {
            wrapper:
                'border-sky-300 bg-sky-50 dark:border-sky-800 dark:bg-sky-950',
            icon: 'text-sky-600 dark:text-sky-300',
            title: 'text-sky-800 dark:text-sky-100',
            message: 'text-sky-700 dark:text-sky-200',
            close: 'text-sky-700 hover:bg-sky-100 dark:text-sky-200 dark:hover:bg-sky-900',
        };
    }

    return {
        wrapper:
            'border-emerald-300 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-950',
        icon: 'text-emerald-600 dark:text-emerald-300',
        title: 'text-emerald-800 dark:text-emerald-100',
        message: 'text-emerald-700 dark:text-emerald-200',
        close: 'text-emerald-700 hover:bg-emerald-100 dark:text-emerald-200 dark:hover:bg-emerald-900',
    };
});

const iconComponent = computed(() => {
    if (props.variant === 'error') return AlertCircle;
    if (props.variant === 'warning') return AlertTriangle;
    if (props.variant === 'info') return Info;
    return CheckCircle;
});

const defaultTitle = computed(() => {
    if (props.variant === 'error') return 'Atenção';
    if (props.variant === 'warning') return 'Aviso';
    if (props.variant === 'info') return 'Informação';
    return 'Sucesso';
});
</script>

<template>
    <div
        :class="['min-w-0 rounded-lg border px-4 py-3', variantClasses.wrapper]"
        :role="variant === 'error' ? 'alert' : 'status'"
        aria-atomic="true"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                <component
                    :is="iconComponent"
                    :class="[
                        'mt-0.5 h-5 w-5 flex-shrink-0',
                        variantClasses.icon,
                    ]"
                    aria-hidden="true"
                />
                <div class="min-w-0 break-words">
                    <p :class="['text-sm font-semibold', variantClasses.title]">
                        {{ title || defaultTitle }}
                    </p>
                    <div :class="['text-sm', variantClasses.message]">
                        <p>{{ message }}</p>
                        <slot />
                    </div>
                </div>
            </div>
            <button
                v-if="dismissible"
                type="button"
                :class="[
                    'shrink-0 cursor-pointer rounded p-1 transition-colors',
                    variantClasses.close,
                ]"
                aria-label="Fechar mensagem"
                @click="emit('dismiss')"
            >
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
