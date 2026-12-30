<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ShieldCheck, UserPlus } from '@lucide/vue';
import { login as loginPage } from '@routes/index';
import { store as registerStore } from '@routes/register';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(registerStore.url(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Initial Setup" />
    <AuthLayout title="Create Administrator Account" subtitle="First-time setup for your ServiceLog garage">
        <div
            class="mb-5 flex items-start gap-2.5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs text-emerald-800 dark:text-emerald-300"
        >
            <ShieldCheck class="mt-0.5 size-4 shrink-0" />
            <p>
                The first account created automatically becomes the <strong>Administrator</strong>. Once registered, public sign-up closes and additional household users can be invited from Admin → Users.
            </p>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div class="space-y-1.5">
                <Label for="name">Full name</Label>
                <Input
                    id="name"
                    v-model="form.name"
                    type="text"
                    autocomplete="name"
                    placeholder="Alex Taylor"
                    required
                    autofocus
                />
                <p v-if="form.errors.name" class="text-xs text-destructive">
                    {{ form.errors.name }}
                </p>
            </div>

            <div class="space-y-1.5">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="username"
                    inputmode="email"
                    placeholder="alex@example.co.nz"
                    required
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
                    autocomplete="new-password"
                    placeholder="Minimum 8 characters"
                    required
                />
                <p v-if="form.errors.password" class="text-xs text-destructive">
                    {{ form.errors.password }}
                </p>
            </div>

            <div class="space-y-1.5">
                <Label for="password_confirmation">Confirm password</Label>
                <Input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Repeat your password"
                    required
                />
                <p v-if="form.errors.password_confirmation" class="text-xs text-destructive">
                    {{ form.errors.password_confirmation }}
                </p>
            </div>

            <Button type="submit" class="w-full" :disabled="form.processing">
                <UserPlus class="size-4" />
                {{ form.processing ? 'Creating account...' : 'Create administrator account' }}
            </Button>
        </form>

        <div class="mt-5 border-t border-border pt-4 text-center text-sm text-muted-foreground">
            Already have an account?
            <Link
                :href="loginPage.url()"
                class="inline-flex min-h-11 items-center px-1 font-medium text-emerald-600 hover:underline dark:text-emerald-400"
            >
                Sign in
            </Link>
        </div>
    </AuthLayout>
</template>
