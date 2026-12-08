
<script setup lang="ts">
import PageHeaderTitle from '@/components/PageHeaderTitle.vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';

interface Props {
    title: string;
    subtitle?: string;
    spacerClass?: string;
}

withDefaults(defineProps<Props>(), {
    spacerClass: 'h-[88px] sm:h-[100px]',
});

const header = ref<HTMLElement | null>(null);
let observer: ResizeObserver | undefined;

onMounted(() => {
    if (!header.value) return;

    const updateToastOffset = () => {
        if (header.value) {
            document.documentElement.style.setProperty(
                '--toast-header-offset',
                `${header.value.getBoundingClientRect().bottom + 12}px`,
            );
        }
    };

    updateToastOffset();
    observer = new ResizeObserver(updateToastOffset);
    observer.observe(header.value);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    document.documentElement.style.removeProperty('--toast-header-offset');
});
</script>

<template>
    <div ref="header" class="fixed top-0 left-0 right-0 lg:left-64 z-40 bg-gradient-to-br from-amber-50 to-orange-100">
        <PageHeaderTitle :title="title" :subtitle="subtitle" />
    </div>
    <div :class="spacerClass"></div>
</template>