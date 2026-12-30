<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import type { SharedPageProps } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Lock, LogIn, ShieldCheck, UserPlus } from '@lucide/vue';
import { register as registerPage } from '@routes/index';
import { store as loginStore } from '@routes/login';
import { computed } from 'vue';

defineProps<{
    registrationOpen: boolean;
}>();

const page = usePage<SharedPageProps>();
const flashStatus = computed(() => page.props.flash.status);
const flashError = computed(() => page.props.flash.error);
const cfAccessEnabled = computed(() => page.props.app.cfAccessEnabled);

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

function submit() {
    form.post(loginStore.url(), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Sign in" />
    <AuthLayout title="Sign in to ServiceLog" subtitle="NZ Vehicle Service & Compliance Logbook">
        <div
            v-if="flashStatus"
            class="mb-4 rounded-lg border border-border bg-muted px-3.5 py-2.5 text-sm text-foreground"
        >
            {{ flashStatus }}
        </div>
        <div
            v-if="flashError"
            class="mb-4 rounded-lg border border-destructive/30 bg-destructive/10 px-3.5 py-2.5 text-sm text-destructive"
        >
            {{ flashError }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div class="space-y-1.5">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="username"
                    inputmode="email"
                    placeholder="you@example.co.nz"
                    required
                    autofocus
                />
                <p v-if="form.errors.email" class="text-xs text-destructive">
                    {{ form.errors.email }}
                </p>
            </div>

            <div class="space-y-1.5">
                <Label for="password">Password</Label>
                <Input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="••••••••"
                    required
                />
                <p v-if="form.errors.password" class="text-xs text-destructive">
                    {{ form.errors.password }}
                </p>
            </div>

            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 select-none">
                <input
                    v-model="form.remember"
                    type="checkbox"
                    class="size-4 rounded border-input accent-emerald-600 focus:ring-2 focus:ring-ring"
                />
                <span class="text-sm text-muted-foreground">Keep me signed in on this device</span>
            </label>

            <Button type="submit" class="w-full" :disabled="form.processing">
                <LogIn class="size-4" />
                {{ form.processing ? 'Signing in...' : 'Sign in' }}
            </Button>
        </form>

        <div
            v-if="cfAccessEnabled"
            class="mt-4 flex items-start gap-2 rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-3 text-xs text-emerald-700 dark:text-emerald-300"
        >
            <ShieldCheck class="mt-0.5 size-4 shrink-0" />
            <span>
                Cloudflare Access is enabled. Authenticated household members signing in through Cloudflare Zero Trust are matched automatically.
            </span>
        </div>

        <div class="mt-5 border-t border-border pt-4 text-center text-sm">
            <template v-if="registrationOpen">
                <p class="mb-2 text-muted-foreground">First time setting up ServiceLog?</p>
                <Link
                    :href="registerPage.url()"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 font-medium text-emerald-600 hover:underline dark:text-emerald-400"
                >
                    <UserPlus class="size-4" />
                    Create initial administrator account
                </Link>
            </template>
            <div v-else class="flex items-start gap-2 text-left text-xs text-muted-foreground">
                <Lock class="mt-0.5 size-4 shrink-0" />
                <p>
                    ServiceLog uses invite-only household access. Ask an existing administrator to create your account in
                    <span class="font-medium text-foreground">Admin → Users</span>.
                </p>
            </div>
        </div>
    </AuthLayout>
</template>
