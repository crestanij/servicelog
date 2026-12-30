<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { Gauge, Moon, Sun } from '@lucide/vue';

defineProps<{
    title: string;
    subtitle?: string;
}>();

const { toggleDark } = useAppearance();
</script>

<template>
    <div class="flex min-h-dvh flex-col items-center justify-center bg-background px-4 py-8 text-foreground">
        <button
            type="button"
            class="fixed right-4 top-4 inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-border bg-card text-muted-foreground hover:text-foreground cursor-pointer"
            aria-label="Toggle theme"
            @click="toggleDark"
        >
            <Sun class="hidden size-4 dark:block" />
            <Moon class="size-4 dark:hidden" />
        </button>

        <div class="w-full max-w-md space-y-6">
            <div class="flex flex-col items-center text-center">
                <div class="mb-3 flex size-12 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
                    <Gauge class="size-6" />
                </div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ title }}</h1>
                <p v-if="subtitle" class="mt-1 text-sm text-muted-foreground">{{ subtitle }}</p>
            </div>

            <div class="rounded-xl border border-border bg-card p-6 shadow-xs">
                <slot />
            </div>
        </div>
    </div>
</template>
