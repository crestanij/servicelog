<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import type { SharedPageProps } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Camera,
    Car,
    Gauge,
    Info,
    LogOut,
    Menu,
    Moon,
    Plug,
    Shield,
    Sun,
    Users,
    Wrench,
    X,
} from '@lucide/vue';
import { dashboard, logout } from '@routes/index';
import { about as adminAbout } from '@routes/admin';
import { index as adminIntegrationsIndex } from '@routes/admin/integrations';
import { index as adminLoginLogsIndex } from '@routes/admin/login-logs';
import { index as adminUsersIndex } from '@routes/admin/users';
import { index as ingestionsIndex } from '@routes/ingestions';
import { index as vehiclesIndex } from '@routes/vehicles';
import { index as workshopsIndex } from '@routes/workshops';
import { computed, ref } from 'vue';

defineProps<{
    title?: string;
}>();

const page = usePage<SharedPageProps>();
const { toggleDark } = useAppearance();
const mobileMenuOpen = ref(false);

const user = computed(() => page.props.auth.user);
const flashSuccess = computed(() => page.props.flash.success);
const flashError = computed(() => page.props.flash.error);
const flashStatus = computed(() => page.props.flash.status);

const currentPath = computed(() => {
    const url = page.url || '/';
    return url.split('?')[0];
});

function isActive(href: string): boolean {
    if (href === '/') return currentPath.value === '/';
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`);
}

const mainNav = [
    { label: 'Dashboard', href: dashboard.url(), icon: Gauge },
    { label: 'Garage', href: vehiclesIndex.url(), icon: Car },
    { label: 'Scan Invoice', href: ingestionsIndex.url(), icon: Camera },
    { label: 'Workshops', href: workshopsIndex.url(), icon: Wrench },
];

const adminNav = [
    { label: 'Users', href: adminUsersIndex.url(), icon: Users },
    { label: 'Integrations', href: adminIntegrationsIndex.url(), icon: Plug },
    { label: 'Login Logs', href: adminLoginLogsIndex.url(), icon: Shield },
    { label: 'About', href: adminAbout.url(), icon: Info },
];

function handleLogout() {
    mobileMenuOpen.value = false;
    router.post(logout.url());
}
</script>

<template>
    <div class="min-h-dvh bg-background text-foreground md:flex">
        <!-- Desktop Sidebar -->
        <aside
            class="no-print hidden md:sticky md:top-0 md:z-20 md:flex md:h-dvh md:w-64 md:shrink-0 md:flex-col md:border-r md:border-sidebar-border md:bg-sidebar md:text-sidebar-foreground"
        >
            <div class="flex h-14 items-center gap-2.5 border-b border-sidebar-border px-4">
                <div class="flex size-8 items-center justify-center rounded-lg bg-emerald-600 text-white">
                    <Gauge class="size-4" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold leading-tight">ServiceLog</p>
                    <p class="truncate text-[11px] text-muted-foreground">NZ Vehicle Logbook</p>
                </div>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto p-3">
                <Link
                    v-for="item in mainNav"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex min-h-10 items-center gap-2.5 rounded-md px-3 py-2 text-sm font-medium transition-colors',
                        isActive(item.href)
                            ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                            : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-foreground',
                    ]"
                >
                    <component :is="item.icon" class="size-4 shrink-0" />
                    <span class="truncate">{{ item.label }}</span>
                </Link>

                <div v-if="user?.is_admin" class="pt-4">
                    <p class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                        Admin
                    </p>
                    <Link
                        v-for="item in adminNav"
                        :key="item.href"
                        :href="item.href"
                        :class="[
                            'flex min-h-10 items-center gap-2.5 rounded-md px-3 py-2 text-sm font-medium transition-colors',
                            isActive(item.href)
                                ? 'bg-sidebar-accent text-sidebar-accent-foreground'
                                : 'text-muted-foreground hover:bg-sidebar-accent/60 hover:text-sidebar-foreground',
                        ]"
                    >
                        <component :is="item.icon" class="size-4 shrink-0" />
                        <span class="truncate">{{ item.label }}</span>
                    </Link>
                </div>
            </nav>

            <div class="border-t border-sidebar-border p-3">
                <div class="mb-2 flex items-center justify-between gap-2 px-1">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium">{{ user?.name }}</p>
                        <p class="truncate text-[11px] text-muted-foreground">{{ user?.email }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-sidebar-accent hover:text-foreground cursor-pointer"
                        title="Toggle Dark / Light mode"
                        @click="toggleDark"
                    >
                        <Sun class="hidden size-4 dark:block" />
                        <Moon class="size-4 dark:hidden" />
                    </button>
                </div>
                <button
                    type="button"
                    class="flex w-full items-center gap-2 rounded-md px-2.5 py-2 text-xs font-medium text-muted-foreground hover:bg-sidebar-accent hover:text-foreground cursor-pointer"
                    @click="handleLogout"
                >
                    <LogOut class="size-3.5" />
                    Sign out
                </button>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Mobile Sticky Header -->
            <header
                class="no-print sticky top-0 z-20 flex h-14 items-center justify-between border-b border-border bg-background px-4 md:hidden"
            >
                <Link :href="dashboard.url()" class="flex items-center gap-2">
                    <div class="flex size-8 items-center justify-center rounded-lg bg-emerald-600 text-white">
                        <Gauge class="size-4" />
                    </div>
                    <span class="text-sm font-semibold">ServiceLog</span>
                </Link>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent"
                        aria-label="Toggle theme"
                        @click="toggleDark"
                    >
                        <Sun class="hidden size-5 dark:block" />
                        <Moon class="size-5 dark:hidden" />
                    </button>
                    <button
                        type="button"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-muted-foreground hover:bg-accent"
                        aria-label="Open menu"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <X v-if="mobileMenuOpen" class="size-5" />
                        <Menu v-else class="size-5" />
                    </button>
                </div>
            </header>

            <!-- Mobile Slide-Down Drawer for Admin & Account -->
            <div
                v-if="mobileMenuOpen"
                class="no-print border-b border-border bg-card px-4 py-3 md:hidden"
            >
                <div class="mb-3 flex items-center justify-between">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">{{ user?.name }}</p>
                        <p class="truncate text-xs text-muted-foreground">{{ user?.email }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-md border border-border px-3 text-xs font-medium"
                        @click="handleLogout"
                    >
                        <LogOut class="size-3.5" />
                        Sign out
                    </button>
                </div>
                <div v-if="user?.is_admin" class="grid grid-cols-2 gap-2 border-t border-border pt-3 sm:grid-cols-4">
                    <Link
                        v-for="item in adminNav"
                        :key="item.href"
                        :href="item.href"
                        class="flex min-h-11 flex-col items-center justify-center gap-1 rounded-md border border-border bg-background px-2 py-2 text-xs font-medium"
                        @click="mobileMenuOpen = false"
                    >
                        <component :is="item.icon" class="size-4" />
                        <span>{{ item.label }}</span>
                    </Link>
                </div>
            </div>

            <!-- Page Content -->
            <main class="min-w-0 flex-1 px-4 py-5 pb-24 md:px-8 md:py-6 md:pb-8">
                <div class="mx-auto w-full max-w-6xl min-w-0 space-y-5">
                    <div
                        v-if="flashSuccess"
                        class="no-print rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300"
                    >
                        {{ flashSuccess }}
                    </div>
                    <div
                        v-if="flashError"
                        class="no-print rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive"
                    >
                        {{ flashError }}
                    </div>
                    <div
                        v-if="flashStatus"
                        class="no-print rounded-lg border border-border bg-muted px-4 py-3 text-sm text-foreground"
                    >
                        {{ flashStatus }}
                    </div>

                    <slot />
                </div>
            </main>
        </div>

        <!-- Android / Mobile Fixed Solid Bottom Navigation Bar -->
        <nav
            class="no-print fixed inset-x-0 bottom-0 z-30 border-t border-border bg-background pb-[env(safe-area-inset-bottom)] md:hidden"
        >
            <div class="grid grid-cols-4">
                <Link
                    v-for="item in mainNav"
                    :key="item.href"
                    :href="item.href"
                    :class="[
                        'flex min-h-14 flex-col items-center justify-center gap-1 px-1 py-1.5 text-[11px] font-medium transition-colors',
                        isActive(item.href) ? 'text-emerald-600 dark:text-emerald-400' : 'text-muted-foreground',
                    ]"
                >
                    <component :is="item.icon" class="size-5" />
                    <span class="truncate">{{ item.label }}</span>
                </Link>
            </div>
        </nav>
    </div>
</template>
