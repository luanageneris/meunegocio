<script setup lang="ts">
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { CircleHelp } from 'lucide-vue-next';
import type { TooltipContentProps } from 'reka-ui';
import { ref } from 'vue';

defineProps<{
    content: string;
    side?: TooltipContentProps['side'];
    align?: TooltipContentProps['align'];
    clickable?: boolean;
    touchLabel?: string;
    touchClass?: string;
}>();

const open = ref(false);
const touchOpen = ref(false);
</script>

<template>
    <TooltipProvider :delay-duration="500" :skip-delay-duration="0">
        <Tooltip v-model:open="open" :disable-closing-trigger="clickable">
            <TooltipTrigger as-child @click="clickable && (open = !open)">
                <slot />
            </TooltipTrigger>
            <TooltipContent
                :side="side"
                :align="align"
                class="max-w-[min(16rem,calc(100vw-2rem))] break-words text-xs leading-relaxed"
            >
                {{ content }}
            </TooltipContent>
        </Tooltip>

        <Tooltip
            v-if="touchLabel"
            v-model:open="touchOpen"
            :disable-closing-trigger="true"
        >
            <TooltipTrigger as-child>
                <button
                    type="button"
                    :aria-label="touchLabel"
                    :aria-expanded="touchOpen"
                    :class="touchClass"
                    class="touch-help size-11 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:text-foreground"
                    @click="touchOpen = !touchOpen"
                >
                    <CircleHelp class="size-4" aria-hidden="true" />
                </button>
            </TooltipTrigger>
            <TooltipContent
                :side="side"
                :align="align"
                class="max-w-[min(16rem,calc(100vw-2rem))] break-words text-xs leading-relaxed"
            >
                {{ content }}
            </TooltipContent>
        </Tooltip>
    </TooltipProvider>
</template>

<style scoped>
.touch-help {
    display: none;
}

@media (hover: none), (pointer: coarse) {
    .touch-help {
        display: inline-flex;
    }
}
</style>
