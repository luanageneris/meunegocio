<script setup lang="ts">
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import type { TooltipContentProps } from 'reka-ui';

defineProps<{
    content: string;
    side?: TooltipContentProps['side'];
    align?: TooltipContentProps['align'];
}>();
</script>

<template>
    <TooltipProvider :delay-duration="500" :skip-delay-duration="0">
        <Tooltip>
            <TooltipTrigger as-child>
                <slot />
            </TooltipTrigger>
            <TooltipContent
                :side="side"
                :align="align"
                class="max-w-[min(16rem,calc(100vw-2rem))] text-xs leading-relaxed"
            >
                {{ content }}
            </TooltipContent>
        </Tooltip>
    </TooltipProvider>
</template>
