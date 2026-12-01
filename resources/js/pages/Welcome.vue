<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Welcome">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>
    <div class="flex min-h-screen flex-col items-center bg-farm-page p-6 text-farm-dark lg:justify-center lg:p-8">
        <header class="not-has-[nav]:hidden mb-6 w-full max-w-[335px] text-sm lg:max-w-4xl">
            <nav class="flex items-center justify-end gap-4">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="inline-block rounded-lg bg-farm-primary px-5 py-2 text-sm leading-normal text-white hover:brightness-90"
                >
                    Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="inline-block rounded-lg border border-farm-primary px-5 py-2 text-sm leading-normal text-farm-primary hover:bg-farm-primary hover:text-white"
                    >
                        Log in
                    </Link>
                    <Link
                        :href="route('register')"
                        class="inline-block rounded-lg border border-farm-primary px-5 py-2 text-sm leading-normal text-farm-primary hover:bg-farm-primary hover:text-white"
                    >
                        Register
                    </Link>
                </template>
            </nav>
        </header>
    </div>
</template>
