<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import AppearanceTabs from '@/components/AppearanceTabs.vue';
import { type BreadcrumbItem } from '@/types';

import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Appearance settings',
        href: '/settings/appearance',
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Appearance settings" />

        <SettingsLayout>
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <header class="bg-farm-primary px-5 py-3 text-white">
                    <h2 class="font-semibold">Appearance settings</h2>
                    <p class="text-sm text-white/85">Update your account's appearance settings</p>
                </header>

                <div class="p-5">
                    <AppearanceTabs />
                </div>
            </section>
        </SettingsLayout>
    </AppLayout>
</template>