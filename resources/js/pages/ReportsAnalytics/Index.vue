<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Activity, Beef, ChartNoAxesCombined, DollarSign, Factory, HeartPulse, Milk, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';

interface MonthlyVolume {
    label: string;
    production: number;
    sold: number;
}

interface Props {
    report: 'farm-summary' | 'production' | 'health' | 'financial';
    asOf: string;
    farmSummary: {
        stats: { totalHerd: number; lactating: number; monthProduction: number; monthSold: number };
        herdByStatus: { status: string; total: number }[];
        monthly: MonthlyVolume[];
    };
    production: {
        stats: { today: number; month: number; last30Days: number; dailyAverage: number };
        trend: { date: string; label: string; value: number }[];
        monthly: MonthlyVolume[];
    };
    health: {
        stats: { thisMonth: number; lastSixMonths: number; animalsSeen: number };
        byReason: { reason: string; visits: number; lastVisit: string | null }[];
        monthly: { label: string; visits: number }[];
    };
    financial: {
        stats: { moneyIn: number; sales: number; expenses: number; net: number };
        monthly: { label: string; moneyIn: number; sales: number; expenses: number; net: number }[];
    };
}

const props = defineProps<Props>();
const tabs = [
    { key: 'farm-summary', label: 'Farm Summary' },
    { key: 'production', label: 'Production Reports' },
    { key: 'health', label: 'Health Reports' },
    { key: 'financial', label: 'Financial Reports' },
] as const;
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Reports & Analytics', href: route('reports-analytics.index') },
    {
        title: tabs.find((tab) => tab.key === props.report)?.label ?? 'Farm Summary',
        href: route('reports-analytics.index', { report: props.report }),
    },
];

const cards = computed(() => {
    if (props.report === 'production') {
        return [
            { label: "Today's production", value: `${formatLitres(props.production.stats.today)} L`, icon: Milk, color: 'text-cyan-600' },
            { label: 'This month', value: `${formatLitres(props.production.stats.month)} L`, icon: Factory, color: 'text-emerald-600' },
            {
                label: 'Last 30 days',
                value: `${formatLitres(props.production.stats.last30Days)} L`,
                icon: ChartNoAxesCombined,
                color: 'text-blue-600',
            },
            { label: 'Daily average', value: `${formatLitres(props.production.stats.dailyAverage)} L`, icon: Activity, color: 'text-violet-600' },
        ];
    }

    if (props.report === 'health') {
        return [
            { label: 'Visits this month', value: formatNumber(props.health.stats.thisMonth), icon: HeartPulse, color: 'text-amber-600' },
            { label: 'Visits (6 months)', value: formatNumber(props.health.stats.lastSixMonths), icon: Activity, color: 'text-blue-600' },
            { label: 'Animals seen', value: formatNumber(props.health.stats.animalsSeen), icon: Beef, color: 'text-farm-primary' },
        ];
    }

    if (props.report === 'financial') {
        return [
            { label: 'Money in this month', value: formatMoney(props.financial.stats.moneyIn), icon: Wallet, color: 'text-emerald-600' },
            { label: 'Sales this month', value: formatMoney(props.financial.stats.sales), icon: DollarSign, color: 'text-blue-600' },
            { label: 'Expenses this month', value: formatMoney(props.financial.stats.expenses), icon: Activity, color: 'text-rose-600' },
            { label: 'Net this month', value: formatMoney(props.financial.stats.net), icon: ChartNoAxesCombined, color: 'text-farm-primary' },
        ];
    }

    return [
        { label: 'Total herd', value: formatNumber(props.farmSummary.stats.totalHerd), icon: Beef, color: 'text-farm-primary' },
        { label: 'Lactating cows', value: formatNumber(props.farmSummary.stats.lactating), icon: Milk, color: 'text-cyan-600' },
        {
            label: 'Production this month',
            value: `${formatLitres(props.farmSummary.stats.monthProduction)} L`,
            icon: Factory,
            color: 'text-emerald-600',
        },
        {
            label: 'Milk sold this month',
            value: `${formatLitres(props.farmSummary.stats.monthSold)} L`,
            icon: ChartNoAxesCombined,
            color: 'text-blue-600',
        },
    ];
});

const farmVolumeMax = computed(() => Math.max(...props.farmSummary.monthly.flatMap((month) => [month.production, month.sold]), 1));
const productionMonthMax = computed(() => Math.max(...props.production.monthly.map((month) => month.production), 1));
const healthReasonMax = computed(() => Math.max(...props.health.byReason.map((item) => item.visits), 1));
const financialMax = computed(() => Math.max(...props.financial.monthly.flatMap((month) => [month.moneyIn, month.sales, month.expenses]), 1));

function formatNumber(value: number): string {
    return new Intl.NumberFormat('en').format(value);
}

function formatLitres(value: number): string {
    return new Intl.NumberFormat('en', { maximumFractionDigits: 1 }).format(value);
}

function formatMoney(value: number): string {
    return new Intl.NumberFormat('en', { style: 'currency', currency: 'KES', maximumFractionDigits: 0 }).format(value);
}

function widthPercent(value: number, maximum: number): string {
    return `${maximum > 0 ? Math.max(value > 0 ? 1 : 0, (value / maximum) * 100) : 0}%`;
}

function efficiency(month: MonthlyVolume): string {
    return month.production > 0 ? `${formatLitres((month.sold / month.production) * 100)}%` : '—';
}

function netClass(value: number): string {
    return value < 0 ? 'text-rose-700' : 'text-emerald-700';
}
</script>

<template>
    <Head title="Reports & Analytics" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="w-full space-y-5 px-4 py-4 sm:px-6 lg:px-8">
            <header
                class="flex flex-col justify-between gap-3 rounded-xl bg-farm-primary px-4 py-4 text-white shadow-sm sm:flex-row sm:items-center sm:px-6"
            >
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white">Farm insights</p>
                    <h1 class="mt-1 text-2xl font-semibold tracking-tight text-white">Reports &amp; Analytics</h1>
                    <p class="mt-1 text-sm text-white">Review herd, production, health, and financial performance.</p>
                </div>
                <span class="self-start rounded-lg border border-white/50 px-3.5 py-2 text-sm text-white sm:self-auto">{{ asOf }}</span>
            </header>

            <nav aria-label="Report sections" class="flex gap-5 overflow-x-auto border-b border-slate-200 sm:gap-7">
                <Link
                    v-for="tab in tabs"
                    :key="tab.key"
                    :href="route('reports-analytics.index', { report: tab.key })"
                    class="shrink-0 border-b-2 px-1 pb-3 text-sm font-medium transition"
                    :class="
                        report === tab.key
                            ? 'border-farm-primary text-farm-primary'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700'
                    "
                    :aria-current="report === tab.key ? 'page' : undefined"
                >
                    {{ tab.label }}
                </Link>
            </nav>

            <section aria-label="Report summary" class="grid grid-cols-2 gap-2 sm:gap-4 xl:grid-cols-4">
                <article v-for="card in cards" :key="card.label" class="min-w-0 rounded-2xl border border-slate-200/80 bg-white p-3 shadow-sm sm:p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ card.label }}</p>
                            <p class="mt-2 break-words text-xl font-semibold tracking-tight text-farm-dark sm:text-2xl">{{ card.value }}</p>
                        </div>
                        <component :is="card.icon" class="h-5 w-5 shrink-0" :class="card.color" aria-hidden="true" />
                    </div>
                </article>
            </section>

            <template v-if="report === 'farm-summary'">
                <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5">
                        <h2 class="text-base font-semibold text-farm-primary">Production and milk sold</h2>
                        <p class="mt-1 text-sm text-slate-500">Monthly volumes for the last six months.</p>
                    </div>
                    <div class="space-y-4" role="img" aria-label="Monthly milk production and sales comparison chart">
                        <div
                            v-for="month in farmSummary.monthly"
                            :key="month.label"
                            class="grid grid-cols-[4.5rem_1fr] items-center gap-x-3 gap-y-2 sm:grid-cols-[5.5rem_1fr]"
                        >
                            <span class="row-span-2 text-xs font-medium text-slate-600 sm:text-sm">{{ month.label }}</span>
                            <div class="flex items-center gap-2">
                                <span class="w-16 shrink-0 text-[11px] text-slate-500">Produced</span>
                                <div class="h-3 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div
                                        class="h-full rounded-full bg-emerald-500"
                                        :style="{ width: widthPercent(month.production, farmVolumeMax) }"
                                    ></div>
                                </div>
                                <span class="w-16 text-right text-xs tabular-nums text-slate-600">{{ formatLitres(month.production) }} L</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-16 shrink-0 text-[11px] text-slate-500">Sold</span>
                                <div class="h-3 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-blue-500" :style="{ width: widthPercent(month.sold, farmVolumeMax) }"></div>
                                </div>
                                <span class="w-16 text-right text-xs tabular-nums text-slate-600">{{ formatLitres(month.sold) }} L</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 flex flex-wrap gap-4 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-full bg-emerald-500"></i>Production</span>
                        <span class="inline-flex items-center gap-2"><i class="h-2.5 w-2.5 rounded-full bg-blue-500"></i>Milk sold</span>
                    </div>
                </section>

                <section class="grid gap-5 lg:grid-cols-2">
                    <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="px-5 py-4 sm:px-6">
                            <h2 class="text-base font-semibold text-farm-primary">Herd by status</h2>
                            <p class="mt-1 text-sm text-slate-500">Active herd distribution.</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th class="px-5 py-3 font-semibold">Status</th>
                                        <th class="px-5 py-3 text-right font-semibold">Animals</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="row in farmSummary.herdByStatus" :key="row.status">
                                        <td class="px-5 py-3 font-medium text-slate-700">{{ row.status }}</td>
                                        <td class="px-5 py-3 text-right tabular-nums text-slate-700">{{ formatNumber(row.total) }}</td>
                                    </tr>
                                    <tr v-if="farmSummary.herdByStatus.length === 0">
                                        <td colspan="2" class="px-5 py-8 text-center text-slate-500">No herd records yet.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </article>
                    <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="px-5 py-4 sm:px-6">
                            <h2 class="text-base font-semibold text-farm-primary">Monthly volume summary</h2>
                            <p class="mt-1 text-sm text-slate-500">Production, sales, and sales-to-production ratio.</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th class="px-4 py-3 font-semibold">Month</th>
                                        <th class="px-4 py-3 text-right font-semibold">Produced</th>
                                        <th class="px-4 py-3 text-right font-semibold">Sold</th>
                                        <th class="px-4 py-3 text-right font-semibold">Efficiency</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="month in farmSummary.monthly" :key="month.label">
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ month.label }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">
                                            {{ formatLitres(month.production) }} L
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">
                                            {{ formatLitres(month.sold) }} L
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">{{ efficiency(month) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </article>
                </section>
            </template>

            <template v-else-if="report === 'production'">
                <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5">
                        <h2 class="text-base font-semibold text-farm-primary">Monthly production</h2>
                        <p class="mt-1 text-sm text-slate-500">Milk production recorded over the last six months.</p>
                    </div>
                    <div class="space-y-3" role="img" aria-label="Milk production by month bar chart">
                        <div
                            v-for="month in production.monthly"
                            :key="month.label"
                            class="grid grid-cols-[4.5rem_1fr] items-center gap-3 sm:grid-cols-[5.5rem_1fr]"
                        >
                            <span class="text-xs font-medium text-slate-600 sm:text-sm">{{ month.label }}</span>
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="h-4 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div
                                        class="h-full rounded-full bg-cyan-500"
                                        :style="{ width: widthPercent(month.production, productionMonthMax) }"
                                    ></div>
                                </div>
                                <span class="w-20 text-right text-xs tabular-nums text-slate-600">{{ formatLitres(month.production) }} L</span>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="px-5 py-4 sm:px-6">
                        <h2 class="text-base font-semibold text-farm-primary">Production summary by month</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                                <tr>
                                    <th class="px-5 py-3.5 font-semibold">Month</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Production</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Milk sold</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Sold / produced</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="month in production.monthly" :key="month.label">
                                    <td class="whitespace-nowrap px-5 py-3.5 text-slate-700">{{ month.label }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700">
                                        {{ formatLitres(month.production) }} L
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700">
                                        {{ formatLitres(month.sold) }} L
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700">{{ efficiency(month) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>

            <template v-else-if="report === 'health'">
                <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5">
                        <h2 class="text-base font-semibold text-farm-primary">Health and breeding visits by reason</h2>
                        <p class="mt-1 text-sm text-slate-500">Recorded visits over the last six months.</p>
                    </div>
                    <div v-if="health.byReason.length" class="space-y-4" role="img" aria-label="Health and breeding visits grouped by reason">
                        <div
                            v-for="item in health.byReason"
                            :key="item.reason"
                            class="grid grid-cols-[minmax(6rem,0.7fr)_1fr_2.5rem] items-center gap-3"
                        >
                            <span class="truncate text-sm font-medium text-slate-700">{{ item.reason }}</span>
                            <div class="h-4 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-amber-500" :style="{ width: widthPercent(item.visits, healthReasonMax) }"></div>
                            </div>
                            <span class="text-right text-sm tabular-nums text-slate-600">{{ item.visits }}</span>
                        </div>
                    </div>
                    <p v-else class="rounded-lg bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                        No health or breeding visits were recorded in the last six months.
                    </p>
                </section>
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="px-5 py-4 sm:px-6">
                        <h2 class="text-base font-semibold text-farm-primary">Visits by reason</h2>
                        <p class="mt-1 text-sm text-slate-500">Most recent visit date for each reason.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                                <tr>
                                    <th class="px-5 py-3.5 font-semibold">Reason</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Visits</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Last visit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="item in health.byReason" :key="item.reason">
                                    <td class="px-5 py-3.5 font-medium text-slate-700">{{ item.reason }}</td>
                                    <td class="px-5 py-3.5 text-right tabular-nums text-slate-700">{{ item.visits }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right text-slate-600">{{ item.lastVisit || '—' }}</td>
                                </tr>
                                <tr v-if="health.byReason.length === 0">
                                    <td colspan="3" class="px-5 py-8 text-center text-slate-500">No health reports yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>

            <template v-else>
                <aside class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                    Financial totals are based on amounts entered in Transactions. Milk sold litres are reported separately and are not converted into
                    revenue.
                </aside>
                <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5">
                        <h2 class="text-base font-semibold text-farm-primary">Monthly financial activity</h2>
                        <p class="mt-1 text-sm text-slate-500">Money in, sales, and expenses recorded over the last six months.</p>
                    </div>
                    <div class="space-y-5" role="img" aria-label="Monthly financial activity chart">
                        <div v-for="month in financial.monthly" :key="month.label" class="space-y-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">{{ month.label }}</h3>
                            <div
                                v-for="item in [
                                    { label: 'Money in', value: month.moneyIn, color: 'bg-emerald-500' },
                                    { label: 'Sales', value: month.sales, color: 'bg-blue-500' },
                                    { label: 'Expenses', value: month.expenses, color: 'bg-rose-500' },
                                ]"
                                :key="item.label"
                                class="grid grid-cols-[4.5rem_1fr_5.5rem] items-center gap-3"
                            >
                                <span class="text-xs text-slate-500">{{ item.label }}</span>
                                <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                                    <div
                                        class="h-full rounded-full"
                                        :class="item.color"
                                        :style="{ width: widthPercent(item.value, financialMax) }"
                                    ></div>
                                </div>
                                <span class="text-right text-xs tabular-nums text-slate-600">{{ formatMoney(item.value) }}</span>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="px-5 py-4 sm:px-6">
                        <h2 class="text-base font-semibold text-farm-primary">Financial summary by month</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-[700px] divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                                <tr>
                                    <th class="px-5 py-3.5 font-semibold">Month</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Money in</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Sales</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Expenses</th>
                                    <th class="px-5 py-3.5 text-right font-semibold">Net</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="month in financial.monthly" :key="month.label">
                                    <td class="whitespace-nowrap px-5 py-3.5 text-slate-700">{{ month.label }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700">
                                        {{ formatMoney(month.moneyIn) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700">
                                        {{ formatMoney(month.sales) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700">
                                        {{ formatMoney(month.expenses) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums" :class="netClass(month.net)">
                                        {{ formatMoney(month.net) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
        </main>
    </AppLayout>
</template>
