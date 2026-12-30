<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Info, KeyRound, Plug, ShieldCheck, Users } from '@lucide/vue';
import { about as adminAbout } from '@routes/admin';
import { index as adminIntegrationsIndex } from '@routes/admin/integrations';
import { index as adminLoginLogsIndex } from '@routes/admin/login-logs';
import { index as adminUsersIndex } from '@routes/admin/users';
import { computed } from 'vue';

const page = usePage();
const currentPath = computed(() => (page.url || '/').split('?')[0]);

const adminSections = [
    {
        title: 'Users',
        href: adminUsersIndex.url(),
        icon: Users,
    },
    {
        title: 'Integrations',
        href: adminIntegrationsIndex.url(),
        icon: Plug,
    },
    {
        title: 'Login Logs',
        href: adminLoginLogsIndex.url(),
        icon: KeyRound,
    },
    {
        title: 'About',
        href: adminAbout.url(),
        icon: Info,
    },
];

function isSectionActive(href: string): boolean {
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`);
}
</script>

<template>
    <div class="flex min-w-0 flex-col gap-5">
        <!-- Unified Admin Sub-Navigation -->
        <div class="flex flex-col gap-3 border-b border-border/70 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2.5">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400">
                    <ShieldCheck class="size-5" />
                </div>
                <div>
                    <p class="text-sm font-semibold leading-tight">Admin Area</p>
                    <p class="text-xs text-muted-foreground">
                        User access, CarJam MCP integrations, login audit logs, and system info
                    </p>
                </div>
            </div>

            <nav aria-label="Admin sections" class="flex flex-wrap items-center gap-1.5">
                <Link
                    v-for="item in adminSections"
                    :key="item.href"
                    :href="item.href"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="
                        isSectionActive(item.href)
                            ? 'border-emerald-500/40 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300'
                            : 'border-transparent text-muted-foreground hover:border-border hover:bg-muted/60 hover:text-foreground'
                    "
                >
                    <component :is="item.icon" class="size-4" />
                    <span>{{ item.title }}</span>
                </Link>
            </nav>
        </div>

        <slot />
    </div>
</template>
