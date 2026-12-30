<script setup lang="ts">
import { cn } from '@/lib/utils';
import { X } from '@lucide/vue';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import type { HTMLAttributes } from 'vue';

const props = defineProps<{
    open: boolean;
    title?: string;
    description?: string;
    class?: HTMLAttributes['class'];
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();
</script>

<template>
    <DialogRoot :open="props.open" @update:open="emit('update:open', $event)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-black/60 data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0" />
            <DialogContent
                :class="
                    cn(
                        'fixed left-1/2 top-1/2 z-50 grid max-h-[90dvh] w-[calc(100%-2rem)] max-w-lg -translate-x-1/2 -translate-y-1/2 gap-4 overflow-y-auto rounded-xl border border-border bg-card p-6 text-card-foreground shadow-lg',
                        props.class,
                    )
                "
            >
                <div v-if="props.title || props.description" class="flex flex-col space-y-1.5 pr-8">
                    <DialogTitle v-if="props.title" class="text-lg font-semibold leading-none tracking-tight">
                        {{ props.title }}
                    </DialogTitle>
                    <DialogDescription v-if="props.description" class="text-sm text-muted-foreground">
                        {{ props.description }}
                    </DialogDescription>
                </div>
                <slot />
                <DialogClose
                    class="absolute right-4 top-4 inline-flex h-9 w-9 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                    aria-label="Close"
                >
                    <X class="size-4" />
                </DialogClose>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
