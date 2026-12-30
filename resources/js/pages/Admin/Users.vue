<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Dialog from '@/components/ui/Dialog.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatNzDate } from '@/lib/utils';
import type { SharedPageProps } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { KeyRound, Shield, ShieldCheck, Trash2, UserPlus, Users } from '@lucide/vue';
import {
    destroy as adminUserDestroy,
    resetPassword as adminUserResetPassword,
    store as adminUserStore,
    toggleAdmin as adminUserToggleAdmin,
} from '@routes/admin/users';
import { computed, ref } from 'vue';

interface AdminUserRow {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    created_at: string | null;
}

defineProps<{
    users: AdminUserRow[];
}>();

const page = usePage<SharedPageProps>();
const currentUserId = computed(() => page.props.auth.user?.id ?? null);

const createForm = useForm({
    name: '',
    email: '',
    password: '',
    is_admin: false,
});

const resetTarget = ref<AdminUserRow | null>(null);
const resetForm = useForm({
    password: '',
});

const deleteTarget = ref<AdminUserRow | null>(null);
const deleteProcessing = ref(false);
const togglingUserId = ref<number | null>(null);

function submitCreate() {
    createForm.post(adminUserStore.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
        },
    });
}

function handleToggleAdmin(user: AdminUserRow) {
    togglingUserId.value = user.id;
    router.patch(
        adminUserToggleAdmin.url(user.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                togglingUserId.value = null;
            },
        },
    );
}

function openResetPassword(user: AdminUserRow) {
    resetTarget.value = user;
    resetForm.reset();
    resetForm.clearErrors();
}

function submitResetPassword() {
    if (!resetTarget.value) return;
    resetForm.patch(adminUserResetPassword.url(resetTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            resetTarget.value = null;
            resetForm.reset();
        },
    });
}

function executeDelete() {
    if (!deleteTarget.value) return;
    deleteProcessing.value = true;
    router.delete(adminUserDestroy.url(deleteTarget.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleteProcessing.value = false;
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <Head title="Admin · Users" />
    <AppLayout title="Admin · Users">
        <AdminLayout>
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight">User Management</h1>
            <p class="text-sm text-muted-foreground">
                Invite household members to share the garage, manage administrator privileges, and reset passwords.
            </p>
        </div>

        <!-- Create / Invite User Form -->
        <Card class="p-5">
            <div class="mb-4 flex items-center gap-2">
                <UserPlus class="size-5 text-emerald-600 dark:text-emerald-400" />
                <div>
                    <h2 class="text-base font-semibold">Create / Invite User</h2>
                    <p class="text-xs text-muted-foreground">
                        New accounts can sign in immediately with email &amp; password or via matching Cloudflare Access email.
                    </p>
                </div>
            </div>

            <form class="space-y-4" @submit.prevent="submitCreate">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                    <div class="space-y-1.5">
                        <Label for="new-name">Full name</Label>
                        <Input
                            id="new-name"
                            v-model="createForm.name"
                            type="text"
                            placeholder="Sam Taylor"
                            required
                        />
                        <p v-if="createForm.errors.name" class="text-xs text-destructive">
                            {{ createForm.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="new-email">Email address</Label>
                        <Input
                            id="new-email"
                            v-model="createForm.email"
                            type="email"
                            inputmode="email"
                            placeholder="sam@example.co.nz"
                            required
                        />
                        <p v-if="createForm.errors.email" class="text-xs text-destructive">
                            {{ createForm.errors.email }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="new-password">Initial password</Label>
                        <Input
                            id="new-password"
                            v-model="createForm.password"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Minimum 8 characters"
                            required
                        />
                        <p v-if="createForm.errors.password" class="text-xs text-destructive">
                            {{ createForm.errors.password }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <label class="flex min-h-11 cursor-pointer items-center gap-2.5 select-none">
                        <input
                            v-model="createForm.is_admin"
                            type="checkbox"
                            class="size-4 rounded border-input accent-emerald-600 focus:ring-2 focus:ring-ring"
                        />
                        <span class="text-sm text-foreground">Grant administrator privileges</span>
                    </label>

                    <Button type="submit" :disabled="createForm.processing">
                        <UserPlus class="size-4" />
                        {{ createForm.processing ? 'Creating...' : 'Create user' }}
                    </Button>
                </div>
            </form>
        </Card>

        <!-- Users List -->
        <Card class="overflow-hidden">
            <div class="flex items-center justify-between border-b border-border px-5 py-4">
                <div class="flex items-center gap-2">
                    <Users class="size-5 text-emerald-600 dark:text-emerald-400" />
                    <h2 class="text-base font-semibold">Accounts ({{ users.length }})</h2>
                </div>
            </div>

            <div class="divide-y divide-border">
                <div
                    v-for="u in users"
                    :key="u.id"
                    class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="truncate text-sm font-semibold">{{ u.name }}</span>
                            <Badge v-if="u.is_admin" variant="success">
                                <ShieldCheck class="mr-1 size-3" />
                                Admin
                            </Badge>
                            <Badge v-else variant="secondary">Member</Badge>
                            <Badge v-if="u.id === currentUserId" variant="outline">You</Badge>
                        </div>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ u.email }}
                            <span v-if="u.created_at"> · Joined {{ formatNzDate(u.created_at) }}</span>
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            size="sm"
                            variant="outline"
                            :disabled="togglingUserId === u.id || (u.id === currentUserId && u.is_admin)"
                            :title="
                                u.id === currentUserId && u.is_admin
                                    ? 'You cannot remove your own administrator role'
                                    : undefined
                            "
                            @click="handleToggleAdmin(u)"
                        >
                            <Shield class="size-3.5" />
                            {{ u.is_admin ? 'Revoke Admin' : 'Make Admin' }}
                        </Button>

                        <Button size="sm" variant="outline" @click="openResetPassword(u)">
                            <KeyRound class="size-3.5" />
                            Reset Password
                        </Button>

                        <Button
                            size="sm"
                            variant="destructive"
                            :disabled="u.id === currentUserId"
                            :title="u.id === currentUserId ? 'You cannot delete your own account' : undefined"
                            @click="deleteTarget = u"
                        >
                            <Trash2 class="size-3.5" />
                            Delete
                        </Button>
                    </div>
                </div>
            </div>
        </Card>

        <!-- Reset Password Dialog -->
        <Dialog
            :open="resetTarget !== null"
            title="Reset User Password"
            :description="resetTarget ? `Set a new password for ${resetTarget.name} (${resetTarget.email}).` : undefined"
            @update:open="(val) => { if (!val) resetTarget = null; }"
        >
            <form class="space-y-4" @submit.prevent="submitResetPassword">
                <div class="space-y-1.5">
                    <Label for="reset-password">New password</Label>
                    <Input
                        id="reset-password"
                        v-model="resetForm.password"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Minimum 8 characters"
                        required
                    />
                    <p v-if="resetForm.errors.password" class="text-xs text-destructive">
                        {{ resetForm.errors.password }}
                    </p>
                </div>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <Button type="button" variant="outline" @click="resetTarget = null">
                        Cancel
                    </Button>
                    <Button type="submit" :disabled="resetForm.processing">
                        {{ resetForm.processing ? 'Updating...' : 'Update password' }}
                    </Button>
                </div>
            </form>
        </Dialog>

        <!-- Delete User Dialog -->
        <Dialog
            :open="deleteTarget !== null"
            title="Delete User Account"
            description="This immediately revokes their access to ServiceLog. Shared vehicles and service records remain intact."
            @update:open="(val) => { if (!val) deleteTarget = null; }"
        >
            <p v-if="deleteTarget" class="text-sm">
                Delete account for <strong>{{ deleteTarget.name }}</strong> ({{ deleteTarget.email }})?
            </p>
            <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" @click="deleteTarget = null">
                    Cancel
                </Button>
                <Button
                    type="button"
                    variant="destructive"
                    :disabled="deleteProcessing"
                    @click="executeDelete"
                >
                    {{ deleteProcessing ? 'Deleting...' : 'Delete user' }}
                </Button>
            </div>
        </Dialog>
        </AdminLayout>
    </AppLayout>
</template>
