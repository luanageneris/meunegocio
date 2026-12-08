<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';

withDefaults(
    defineProps<{
        loading?: 'eager' | 'lazy';
    }>(),
    {
        loading: 'eager',
    },
);

const { appearance } = useAppearance();
</script>

<template>
    <picture class="block">
        <source
            srcset="/images/logo/meu-negocio-logo-dark.webp"
            type="image/webp"
            :media="
                appearance === 'system'
                    ? '(prefers-color-scheme: dark)'
                    : appearance === 'dark'
                      ? 'all'
                      : 'not all'
            "
        />
        <img
            src="/images/logo/meu-negocio-logo-light.webp"
            alt="Meu Negócio"
            width="1536"
            height="1024"
            :loading="loading"
            decoding="async"
            class="h-auto w-full"
        />
    </picture>
</template>
