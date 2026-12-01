<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { Link } from '@inertiajs/vue3';
import {
    Baby,
    Beef,
    ChartNoAxesCombined,
    ChartSpline,
    CircleDot,
    Droplet,
    HeartPulse,
    LayoutGrid,
    List,
    Milk,
    Sparkles,
    Tag,
    TrendingUp,
    Wallet,
} from 'lucide-vue-next';
import type { Component } from 'vue';
import AppLogo from './AppLogo.vue';

const mainNavItems: { title: string; url: string; icon: Component }[] = [
    {
        title: 'Overview',
        url: route('dashboard'),
        icon: LayoutGrid,
    },
    {
        title: 'All animals',
        url: route('animals.index'),
        icon: List,
    },
    {
        title: 'Calves',
        url: route('animals.index', { status: 'calves' }),
        icon: Baby,
    },
    {
        title: 'Heifers',
        url: route('animals.index', { status: 'heifers' }),
        icon: Sparkles,
    },
    {
        title: 'Bulls',
        url: route('animals.index', { status: 'bulls' }),
        icon: Beef,
    },
    {
        title: 'Sires',
        url: route('sires.index'),
        icon: TrendingUp,
    },
    {
        title: 'Lactating',
        url: route('animals.index', { status: 'lactating' }),
        icon: Droplet,
    },
    {
        title: 'Dry',
        url: route('animals.index', { status: 'dry' }),
        icon: CircleDot,
    },
    {
        title: 'Pregnant',
        url: route('animals.index', { status: 'pregnant' }),
        icon: HeartPulse,
    },
    {
        title: 'Sold',
        url: route('animals.index', { status: 'sold' }),
        icon: Tag,
    },
    {
        title: 'Milk Records',
        url: route('milk-records.index'),
        icon: Milk,
    },
    {
        title: 'Lactation Performance',
        url: route('lactation-performance.index'),
        icon: ChartSpline,
    },
    {
        title: 'Reports & Analytics',
        url: route('reports-analytics.index'),
        icon: ChartNoAxesCombined,
    },
    {
        title: 'Finance',
        url: route('finance.index'),
        icon: Wallet,
    },
    {
        title: 'Health & Breeding',
        url: route('health-breeding.index'),
        icon: HeartPulse,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
