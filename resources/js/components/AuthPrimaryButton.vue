<script setup lang="ts">
import type { ButtonHTMLAttributes, HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

defineProps<{
    class?: HTMLAttributes['class'];
    type?: ButtonHTMLAttributes['type'];
    disabled?: boolean;
}>();
</script>

<template>
    <button
        v-bind="$attrs"
        :type="type ?? 'button'"
        :disabled="disabled"
        :class="[
            'inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 px-4 py-2.5 font-semibold text-white shadow-lg shadow-orange-500/20 transition hover:opacity-95 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60 md:py-3 [&>svg]:h-4 [&>svg]:w-4 [&>svg]:shrink-0',
            $props.class,
        ]"
    >
        <slot />
    </button>
</template>
