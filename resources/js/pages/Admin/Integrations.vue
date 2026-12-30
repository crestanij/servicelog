<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import Select from '@/components/ui/Select.vue';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    ExternalLink,
    KeyRound,
    Loader2,
    Plug,
    RefreshCw,
    Save,
    ShieldCheck,
    Trash2,
} from '@lucide/vue';
import {
    credentials as carjamCredentials,
    disconnect as carjamDisconnect,
    oauthStart as carjamOAuthStart,
    test as carjamTest,
} from '@routes/admin/integrations/carjam';
import { computed, ref } from 'vue';

interface CarJamConfig {
    mcp_url: string;
    auth_mode: string;
    active_auth_mode: 'oauth' | 'api_key' | 'bearer_token' | 'env_api_key' | 'env_bearer_token' | 'none';
    is_connected: boolean;
    has_api_key: boolean;
    has_access_token: boolean;
    has_refresh_token: boolean;
    env_api_key_set: boolean;
    env_token_set: boolean;
    token_expires_at: string | null;
    connected_at: string | null;
    last_tested_at: string | null;
    last_error: string | null;
    discovered_tools: string[];
    scraper_fallback_enabled: boolean;
    oauth_redirect_uri: string;
}

const props = defineProps<{
    carjam: CarJamConfig;
}>();

const testing = ref(false);
const startingOAuth = ref(false);
const disconnecting = ref(false);

const form = useForm({
    mcp_url: props.carjam.mcp_url,
    credential_type: 'keep' as 'keep' | 'api_key' | 'bearer_token',
    secret_value: '',
    scraper_fallback_enabled: props.carjam.scraper_fallback_enabled,
});

const authModeLabel = computed(() => {
    switch (props.carjam.active_auth_mode) {
        case 'oauth':
            return 'Connected via CarJam OAuth (Free Account)';
        case 'api_key':
            return 'Connected via Admin API Key';
        case 'bearer_token':
            return 'Connected via Admin Bearer Token';
        case 'env_api_key':
            return 'Connected via .env CARJAM_MCP_API_KEY';
        case 'env_bearer_token':
            return 'Connected via .env CARJAM_MCP_ACCESS_TOKEN';
        default:
            return 'Not Connected';
    }
});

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
    }).format(d);
}

function handleStartOAuth() {
    startingOAuth.value = true;
    router.post(
        carjamOAuthStart.url(),
        {},
        {
            onFinish: () => {
                startingOAuth.value = false;
            },
        },
    );
}

function handleSaveCredentials() {
    form.post(carjamCredentials.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.secret_value = '';
            form.credential_type = 'keep';
        },
    });
}

function handleTestConnection() {
    testing.value = true;
    router.post(
        carjamTest.url(),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                testing.value = false;
            },
        },
    );
}

function handleDisconnect() {
    if (!window.confirm('Disconnect stored CarJam MCP credentials? Lookups will fall back to the public scraper and manual entry.')) {
        return;
    }
    disconnecting.value = true;
    router.delete(carjamDisconnect.url(), {
        preserveScroll: true,
        onFinish: () => {
            disconnecting.value = false;
        },
    });
}
</script>

<template>
    <Head title="Admin · Integrations" />
    <AppLayout title="Admin · Integrations">
        <AdminLayout>
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight">Integrations</h1>
            <p class="text-sm text-muted-foreground">
                Configure NZ vehicle plate lookup credentials centrally here — household members never need to edit
                <code class="rounded bg-muted px-1 py-0.5 text-xs">.env</code> or authenticate individually.
            </p>
        </div>

        <!-- Lookup Priority Overview -->
        <Card class="p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <Plug class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold">CarJam MCP (NZ Number Plate Lookup)</h2>
                            <Badge :variant="carjam.is_connected ? 'success' : 'warning'">
                                {{ authModeLabel }}
                            </Badge>
                        </div>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Lookup priority:
                            <span class="font-medium text-foreground">1. CarJam MCP</span>
                            →
                            <span class="font-medium text-foreground">
                                2. Public Scraper Fallback ({{ carjam.scraper_fallback_enabled ? 'Enabled' : 'Disabled' }})
                            </span>
                            →
                            <span class="font-medium text-foreground">3. Manual Entry</span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-if="carjam.is_connected"
                        size="sm"
                        variant="outline"
                        :disabled="testing"
                        @click="handleTestConnection"
                    >
                        <Loader2 v-if="testing" class="size-4 animate-spin" />
                        <RefreshCw v-else class="size-4" />
                        Test Connection
                    </Button>
                    <Button
                        v-if="carjam.auth_mode !== 'none'"
                        size="sm"
                        variant="destructive"
                        :disabled="disconnecting"
                        @click="handleDisconnect"
                    >
                        <Trash2 class="size-4" />
                        Disconnect
                    </Button>
                </div>
            </div>

            <div
                v-if="carjam.last_error"
                class="mt-4 flex items-start gap-2 rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-xs text-destructive"
            >
                <AlertTriangle class="mt-0.5 size-4 shrink-0" />
                <p class="min-w-0 break-words">Last error: {{ carjam.last_error }}</p>
            </div>

            <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-border pt-4 text-xs sm:grid-cols-3">
                <div>
                    <dt class="text-muted-foreground">MCP Endpoint</dt>
                    <dd class="mt-0.5 truncate font-mono text-foreground">{{ carjam.mcp_url }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Connected At</dt>
                    <dd class="mt-0.5 font-medium text-foreground">{{ formatTimestamp(carjam.connected_at) }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Last Verified</dt>
                    <dd class="mt-0.5 font-medium text-foreground">{{ formatTimestamp(carjam.last_tested_at) }}</dd>
                </div>
            </dl>

            <div v-if="carjam.discovered_tools.length > 0" class="mt-3 flex flex-wrap items-center gap-1.5">
                <span class="text-xs text-muted-foreground">Discovered MCP tools:</span>
                <Badge v-for="tool in carjam.discovered_tools" :key="tool" variant="outline" class="font-mono text-[11px]">
                    {{ tool }}
                </Badge>
            </div>
        </Card>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Option A: One-Time Free OAuth Connect -->
            <Card class="flex flex-col justify-between p-5">
                <div class="space-y-3">
                    <div class="flex items-center gap-2">
                        <ShieldCheck class="size-5 text-emerald-600 dark:text-emerald-400" />
                        <h3 class="text-base font-semibold">Option 1 — Free CarJam Account (OAuth 2.1)</h3>
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Sign in <strong>once</strong> with your standard free CarJam account. ServiceLog stores the encrypted
                        access and refresh tokens in SQLite and refreshes them automatically in the background — no user
                        will ever be prompted to sign in again.
                    </p>
                    <div class="rounded-lg border border-border bg-muted/40 p-3 text-xs space-y-1">
                        <p class="font-medium text-foreground">OAuth Callback URL</p>
                        <code class="block break-all font-mono text-[11px] text-muted-foreground">
                            {{ carjam.oauth_redirect_uri }}
                        </code>
                        <p class="text-[11px] text-muted-foreground">
                            Make sure you are accessing ServiceLog via the same host/URL configured in <code class="font-mono">APP_URL</code>.
                        </p>
                    </div>
                    <div v-if="carjam.auth_mode === 'oauth'" class="flex items-center gap-2 text-xs text-emerald-700 dark:text-emerald-400">
                        <CheckCircle2 class="size-4 shrink-0" />
                        <span>
                            OAuth active
                            <template v-if="carjam.has_refresh_token">(auto-refresh enabled)</template>
                            <template v-if="carjam.token_expires_at"> · token expires {{ formatTimestamp(carjam.token_expires_at) }}</template>
                        </span>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-2">
                    <Button
                        type="button"
                        class="bg-emerald-600 text-white hover:bg-emerald-700"
                        :disabled="startingOAuth"
                        @click="handleStartOAuth"
                    >
                        <Loader2 v-if="startingOAuth" class="size-4 animate-spin" />
                        <ExternalLink v-else class="size-4" />
                        {{ carjam.auth_mode === 'oauth' ? 'Reconnect CarJam Account' : 'Connect CarJam Account' }}
                    </Button>
                    <a
                        href="https://www.carjam.co.nz/cms:page?t=mcp-integration"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-10 items-center gap-1 rounded-md px-3 text-xs font-medium text-muted-foreground hover:text-foreground"
                    >
                        CarJam MCP Docs
                        <ExternalLink class="size-3" />
                    </a>
                </div>
            </Card>

            <!-- Option B: API Key / Bearer Token & Fallback Settings -->
            <Card class="p-5">
                <form class="space-y-4" @submit.prevent="handleSaveCredentials">
                    <div class="flex items-center gap-2">
                        <KeyRound class="size-5 text-emerald-600 dark:text-emerald-400" />
                        <h3 class="text-base font-semibold">Option 2 — API Key / Token &amp; Fallback</h3>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Prefer a CarJam Developer <code class="font-mono">API-KEY</code> or pre-issued Bearer token? Save it
                        encrypted here instead of editing <code class="font-mono">.env</code>.
                    </p>

                    <div class="space-y-1.5">
                        <Label for="mcp_url">CarJam MCP Endpoint URL</Label>
                        <Input id="mcp_url" v-model="form.mcp_url" type="url" required />
                        <p v-if="form.errors.mcp_url" class="text-xs text-destructive">{{ form.errors.mcp_url }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="credential_type">Credential Action</Label>
                        <Select id="credential_type" v-model="form.credential_type">
                            <option value="keep">Keep existing credentials (update URL / fallback only)</option>
                            <option value="api_key">Use CarJam Developer API Key (API-KEY header)</option>
                            <option value="bearer_token">Use Static OAuth Bearer Token</option>
                        </Select>
                    </div>

                    <div v-if="form.credential_type !== 'keep'" class="space-y-1.5">
                        <Label for="secret_value">
                            {{ form.credential_type === 'api_key' ? 'CarJam Developer API Key' : 'Bearer Access Token' }}
                        </Label>
                        <Input
                            id="secret_value"
                            v-model="form.secret_value"
                            type="password"
                            autocomplete="off"
                            :placeholder="
                                form.credential_type === 'api_key'
                                    ? 'Paste CarJam API-KEY...'
                                    : 'Paste Bearer access token...'
                            "
                        />
                        <p v-if="form.errors.secret_value" class="text-xs text-destructive">
                            {{ form.errors.secret_value }}
                        </p>
                    </div>

                    <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-border bg-muted/30 p-3 text-xs">
                        <input
                            v-model="form.scraper_fallback_enabled"
                            type="checkbox"
                            class="mt-0.5 size-4 rounded border-input accent-emerald-600"
                        />
                        <span>
                            <span class="block font-medium text-foreground">Enable secondary public scraper fallback</span>
                            <span class="text-muted-foreground">
                                If CarJam MCP is not connected or fails, attempt a polite public CarJam lookup before falling back to manual entry.
                            </span>
                        </span>
                    </label>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <span v-if="carjam.env_api_key_set || carjam.env_token_set" class="text-[11px] text-muted-foreground">
                            Fallback <code class="font-mono">.env</code> token detected
                        </span>
                        <span v-else />
                        <Button type="submit" :disabled="form.processing">
                            <Loader2 v-if="form.processing" class="size-4 animate-spin" />
                            <Save v-else class="size-4" />
                            Save Settings
                        </Button>
                    </div>
                </form>
            </Card>
        </div>
        </AdminLayout>
    </AppLayout>
</template>
