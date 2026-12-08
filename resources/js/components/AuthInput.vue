<script setup lang="ts">
import type { HTMLAttributes, InputHTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const model = defineModel<string>({
    default: '',
});

defineProps<{
    class?: HTMLAttributes['class'];
    type?: InputHTMLAttributes['type'];
}>();
</script>

<template>
    <input
        v-model="model"
        v-bind="$attrs"
        :type="type ?? 'text'"
        :class="[
            'w-full rounded-xl border border-gray-300 not-dark:bg-white px-4 py-2.5 text-gray-800 shadow-sm outline-none transition focus:border-orange-400 focus:ring-2 focus:ring-orange-200 md:py-3 dark:border-border dark:bg-input dark:text-foreground',
            $props.class,
        ]"
    />
</template>
