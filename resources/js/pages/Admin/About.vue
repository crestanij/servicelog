<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Check, Copy, Globe, Info, Plug, Server, Shield, Sparkles, Terminal } from '@lucide/vue';
import { index as adminIntegrationsIndex } from '@routes/admin/integrations';
import { ref } from 'vue';

interface SystemInfo {
    appName: string;
    version: string;
    buildSha: string;
    buildDate: string;
    phpVersion: string;
    laravelVersion: string;
    authMode: string;
    cloudflareAccessEnabled: boolean;
    aiVisionDriver: string;
    aiVisionConfigured: boolean;
    plateLookupAutoFetch: boolean;
    carjamMcpConfigured: boolean;
    carjamMcpAuthMode: string;
    carjamApiConfigured: boolean;
    timezone: string;
}

defineProps<{
    system: SystemInfo;
}>();

const cliCommands = [
    {
        label: 'List all user accounts',
        command: 'php artisan user:list',
    },
    {
        label: 'Create a user (interactive or with flags)',
        command: 'php artisan user:create user@example.co.nz --name="Name" --admin',
    },
    {
        label: 'Reset a user password',
        command: 'php artisan user:reset-password user@example.co.nz',
    },
    {
        label: 'Grant or revoke administrator privileges',
        command: 'php artisan user:admin user@example.co.nz [--revoke]',
    },
    {
        label: 'Delete a user account',
        command: 'php artisan user:delete user@example.co.nz',
    },
];

const copiedCmd = ref<string | null>(null);

async function copyCommand(cmd: string) {
    try {
        await navigator.clipboard.writeText(cmd);
        copiedCmd.value = cmd;
        window.setTimeout(() => {
            if (copiedCmd.value === cmd) {
                copiedCmd.value = null;
            }
        }, 2000);
    } catch {
        // Clipboard unavailable in non-secure context
    }
}
</script>

<template>
    <Head title="Admin · About" />
    <AppLayout title="Admin · About">
        <AdminLayout>
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight">System &amp; About</h1>
            <p class="text-sm text-muted-foreground">
                Runtime versions, authentication posture, integration status, and CLI management reference.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Application & Runtime -->
            <Card class="p-5">
                <div class="mb-4 flex items-center gap-2">
                    <Server class="size-5 text-emerald-600 dark:text-emerald-400" />
                    <h2 class="text-base font-semibold">Application &amp; Runtime</h2>
                </div>
                <dl class="divide-y divide-border text-sm">
                    <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0">
                        <dt class="text-muted-foreground">Application</dt>
                        <dd class="font-medium">{{ system.appName }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-muted-foreground">Version</dt>
                        <dd class="font-mono text-xs font-semibold">v{{ system.version }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-muted-foreground">Build SHA</dt>
                        <dd class="font-mono text-xs">{{ system.buildSha || 'dev' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-muted-foreground">Build Date</dt>
                        <dd class="font-mono text-xs">{{ system.buildDate || 'local' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-muted-foreground">PHP Version</dt>
                        <dd class="font-mono text-xs">{{ system.phpVersion }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="text-muted-foreground">Laravel Version</dt>
                        <dd class="font-mono text-xs">{{ system.laravelVersion }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2.5 last:pb-0">
                        <dt class="flex items-center gap-1.5 text-muted-foreground">
                            <Globe class="size-3.5" />
                            Timezone
                        </dt>
                        <dd class="font-mono text-xs">{{ system.timezone }}</dd>
                    </div>
                </dl>
            </Card>

            <!-- Security & Integrations -->
            <div class="space-y-4">
                <Card class="p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <Shield class="size-5 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="text-base font-semibold">Security &amp; Authentication</h2>
                    </div>
                    <dl class="divide-y divide-border text-sm">
                        <div class="flex flex-col gap-1 py-2.5 first:pt-0 sm:flex-row sm:items-center sm:justify-between">
                            <dt class="text-muted-foreground">Auth Mode</dt>
                            <dd class="font-medium sm:text-right">{{ system.authMode }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-2.5 last:pb-0">
                            <dt class="text-muted-foreground">Cloudflare Access SSO</dt>
                            <dd>
                                <Badge :variant="system.cloudflareAccessEnabled ? 'success' : 'secondary'">
                                    {{ system.cloudflareAccessEnabled ? 'Enabled' : 'Disabled' }}
                                </Badge>
                            </dd>
                        </div>
                    </dl>
                </Card>

                <Card class="p-5">
                    <div class="mb-4 flex items-center gap-2">
                        <Sparkles class="size-5 text-emerald-600 dark:text-emerald-400" />
                        <h2 class="text-base font-semibold">AI Vision &amp; NZ Plate Lookup</h2>
                    </div>
                    <dl class="divide-y divide-border text-sm">
                        <div class="flex items-center justify-between gap-4 py-2.5 first:pt-0">
                            <dt class="text-muted-foreground">AI Vision Driver</dt>
                            <dd class="flex items-center gap-2">
                                <span class="font-mono text-xs uppercase">{{ system.aiVisionDriver }}</span>
                                <Badge :variant="system.aiVisionConfigured ? 'success' : 'warning'">
                                    {{ system.aiVisionConfigured ? 'Configured' : 'Not configured' }}
                                </Badge>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-2.5">
                            <dt class="text-muted-foreground">CarJam MCP (Primary Lookup)</dt>
                            <dd class="flex items-center gap-2">
                                <Badge :variant="system.carjamMcpConfigured ? 'success' : 'warning'">
                                    {{ system.carjamMcpConfigured ? `Connected (${system.carjamMcpAuthMode})` : 'Not connected' }}
                                </Badge>
                                <Link
                                    :href="adminIntegrationsIndex.url()"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                                >
                                    <Plug class="size-3" />
                                    Configure
                                </Link>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-2.5 last:pb-0">
                            <dt class="text-muted-foreground">Public Scraper Fallback</dt>
                            <dd>
                                <Badge :variant="system.plateLookupAutoFetch ? 'success' : 'secondary'">
                                    {{ system.plateLookupAutoFetch ? 'Enabled' : 'Disabled' }}
                                </Badge>
                            </dd>
                        </div>
                    </dl>
                </Card>
            </div>
        </div>

        <!-- CLI User Management Commands -->
        <Card class="p-5">
            <div class="mb-3 flex items-center gap-2">
                <Terminal class="size-5 text-emerald-600 dark:text-emerald-400" />
                <div>
                    <h2 class="text-base font-semibold">CLI User Management Commands</h2>
                    <p class="text-xs text-muted-foreground">
                        Run inside the container (e.g. <code class="rounded bg-muted px-1 py-0.5">docker exec -it servicelog ...</code>) for headless or recovery operations.
                    </p>
                </div>
            </div>

            <div class="space-y-2.5">
                <div
                    v-for="item in cliCommands"
                    :key="item.command"
                    class="flex flex-col gap-2 rounded-lg border border-border bg-muted/40 p-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0 space-y-1">
                        <p class="text-xs font-medium text-muted-foreground">{{ item.label }}</p>
                        <code class="block overflow-x-auto font-mono text-xs text-foreground">
                            {{ item.command }}
                        </code>
                    </div>
                    <Button
                        size="sm"
                        variant="outline"
                        class="shrink-0 self-start sm:self-center"
                        @click="copyCommand(item.command)"
                    >
                        <Check v-if="copiedCmd === item.command" class="size-3.5 text-emerald-600" />
                        <Copy v-else class="size-3.5" />
                        {{ copiedCmd === item.command ? 'Copied' : 'Copy' }}
                    </Button>
                </div>
            </div>

            <div class="mt-4 flex items-start gap-2 rounded-lg border border-border bg-background/60 p-3 text-xs text-muted-foreground">
                <Info class="mt-0.5 size-4 shrink-0" />
                <p>
                    Healthcheck endpoint <code class="rounded bg-muted px-1 py-0.5">/up</code> remains unauthenticated for Docker and Cloudflare Tunnel uptime probes.
                </p>
            </div>
        </Card>
        </AdminLayout>
    </AppLayout>
</template>
