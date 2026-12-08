<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import iconLogo from '../../img/icon-logo.png';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <img
        :src="iconLogo"
        alt="MEU NEGÓCIO"
        width="512"
        height="512"
        decoding="async"
        class="object-contain"
        :class="className"
        v-bind="$attrs"
    />
</template>
