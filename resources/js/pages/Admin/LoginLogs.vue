<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Search, Shield } from '@lucide/vue';
import { computed, ref } from 'vue';

interface LoginAttemptRow {
    id: number;
    email: string | null;
    status: 'success' | 'failed' | 'throttled' | string;
    auth_method: 'password' | 'cloudflare_access' | string;
    failure_reason: string | null;
    ip_address: string | null;
    user_agent: string | null;
    created_at: string | null;
}

const props = defineProps<{
    attempts: LoginAttemptRow[];
}>();

const searchQuery = ref('');
const statusFilter = ref('all');

const filteredAttempts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.attempts.filter((a) => {
        if (statusFilter.value !== 'all' && a.status !== statusFilter.value) {
            return false;
        }
        if (!q) return true;
        return (
            (a.email ?? '').toLowerCase().includes(q) ||
            (a.ip_address ?? '').toLowerCase().includes(q) ||
            (a.failure_reason ?? '').toLowerCase().includes(q) ||
            (a.auth_method ?? '').toLowerCase().includes(q)
        );
    });
});

function statusVariant(status: string): 'success' | 'destructive' | 'warning' | 'secondary' {
    if (status === 'success') return 'success';
    if (status === 'failed') return 'destructive';
    if (status === 'throttled') return 'warning';
    return 'secondary';
}

function authMethodLabel(method: string): string {
    if (method === 'cloudflare_access') return 'Cloudflare Access';
    if (method === 'password') return 'Password';
    return method;
}

function formatTimestamp(iso: string | null): string {
    if (!iso) return '—';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return new Intl.DateTimeFormat('en-NZ', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    }).format(d);
}
</script>

<template>
    <Head title="Admin · Login Logs" />
    <AppLayout title="Admin · Login Logs">
        <AdminLayout>
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight">Login Audit Logs</h1>
            <p class="text-sm text-muted-foreground">
                Last {{ attempts.length }} authentication attempts, including resolved client IPs (CF-Connecting-IP) and failure reasons.
            </p>
        </div>

        <!-- Filters -->
        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
            <div class="relative flex-1 min-w-0">
                <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Filter by email, IP address, or failure reason..."
                    class="pl-9"
                />
            </div>
            <Select v-model="statusFilter" class="sm:w-44">
                <option value="all">All statuses</option>
                <option value="success">Success</option>
                <option value="failed">Failed</option>
                <option value="throttled">Throttled</option>
            </Select>
        </div>

        <Card v-if="filteredAttempts.length === 0" class="flex flex-col items-center justify-center p-10 text-center">
            <Shield class="mb-3 size-10 text-muted-foreground/60" />
            <p class="text-sm font-medium">No login attempts found</p>
            <p class="mt-0.5 text-xs text-muted-foreground">
                {{ attempts.length === 0 ? 'Sign-in activity will be logged here automatically.' : 'Try adjusting your search or status filter.' }}
            </p>
        </Card>

        <template v-else>
            <!-- Desktop Table -->
            <Card class="hidden overflow-hidden md:block">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-border bg-muted/50 text-xs font-medium text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3">Timestamp</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Auth Method</th>
                                <th class="px-4 py-3">Failure Reason</th>
                                <th class="px-4 py-3">Client IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr v-for="attempt in filteredAttempts" :key="attempt.id" class="hover:bg-muted/30">
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-muted-foreground">
                                    {{ formatTimestamp(attempt.created_at) }}
                                </td>
                                <td class="max-w-56 truncate px-4 py-3 font-medium" :title="attempt.email ?? ''">
                                    {{ attempt.email || '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <Badge :variant="statusVariant(attempt.status)">
                                        {{ attempt.status }}
                                    </Badge>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <Badge variant="outline">
                                        {{ authMethodLabel(attempt.auth_method) }}
                                    </Badge>
                                </td>
                                <td class="max-w-52 truncate px-4 py-3 font-mono text-xs text-muted-foreground" :title="attempt.failure_reason ?? ''">
                                    {{ attempt.failure_reason || '—' }}
                                </td>
                                <td
                                    class="whitespace-nowrap px-4 py-3 font-mono text-xs text-muted-foreground"
                                    :title="attempt.user_agent ?? ''"
                                >
                                    {{ attempt.ip_address || '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Card>

            <!-- Mobile Cards -->
            <div class="space-y-3 md:hidden">
                <Card v-for="attempt in filteredAttempts" :key="attempt.id" class="space-y-2 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold">{{ attempt.email || '—' }}</p>
                            <p class="font-mono text-xs text-muted-foreground">
                                {{ formatTimestamp(attempt.created_at) }}
                            </p>
                        </div>
                        <Badge :variant="statusVariant(attempt.status)" class="shrink-0">
                            {{ attempt.status }}
                        </Badge>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                        <Badge variant="outline">{{ authMethodLabel(attempt.auth_method) }}</Badge>
                        <span class="font-mono">{{ attempt.ip_address || '—' }}</span>
                    </div>
                    <p v-if="attempt.failure_reason" class="font-mono text-xs text-destructive">
                        Reason: {{ attempt.failure_reason }}
                    </p>
                </Card>
            </div>
        </template>
        </AdminLayout>
    </AppLayout>
</template>
