<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Beef, ChartColumnIncreasing, ChartLine, ChartNoAxesCombined, ChartPie, DollarSign, Droplet, Factory, Heart, Milk } from 'lucide-vue-next';
import { computed } from 'vue';

interface HerdStats {
    total: number;
    heifers: number;
    pregnant: number;
    lactating: number;
}

interface DashboardStats {
    herd: HerdStats;
    todayProduction: number;
    monthProduction: number;
    todaySales: number;
    monthSales: number;
}

interface ChartPoint {
    label: string;
    value: number;
}

interface ProductionPoint extends ChartPoint {
    date: string;
}

interface HerdCategory extends ChartPoint {
    color: string;
}

interface Props {
    asOf: string;
    stats: DashboardStats;
    herdDistribution: HerdCategory[];
    averageDailyProduction: ChartPoint[];
    productionTrend: ProductionPoint[];
    milkSoldTrend: ChartPoint[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];
const chartLeft = 48;
const chartRight = 704;
const chartTop = 22;
const chartBottom = 178;
const chartHeight = chartBottom - chartTop;
const chartWidth = chartRight - chartLeft;

const statCards = computed(() => [
    { label: 'Total herd', value: formatNumber(props.stats.herd.total), icon: Beef, color: 'text-farm-primary' },
    { label: 'Total heifers', value: formatNumber(props.stats.herd.heifers), icon: Beef, color: 'text-farm-primary' },
    { label: 'Pregnant cows', value: formatNumber(props.stats.herd.pregnant), icon: Heart, color: 'text-farm-danger' },
    { label: 'Lactating cows', value: formatNumber(props.stats.herd.lactating), icon: Droplet, color: 'text-farm-info' },
    { label: "Today's production (L)", value: formatLitres(props.stats.todayProduction), icon: Factory, color: 'text-farm-success' },
    { label: 'This month production (L)', value: formatLitres(props.stats.monthProduction), icon: Milk, color: 'text-farm-info' },
    { label: "Today's sales (L)", value: formatLitres(props.stats.todaySales), icon: DollarSign, color: 'text-farm-success' },
    { label: 'This month sales (L)', value: formatLitres(props.stats.monthSales), icon: ChartLine, color: 'text-farm-primary' },
]);

const distributionTotal = computed(() => props.herdDistribution.reduce((total, item) => total + item.value, 0));
const herdSegments = computed(() => {
    let offset = 0;

    return props.herdDistribution.map((item) => {
        const angle = distributionTotal.value > 0 ? (item.value / distributionTotal.value) * Math.PI * 2 : 0;
        const startAngle = -Math.PI / 2 + offset;
        const endAngle = startAngle + angle;
        const startX = 90 + 68 * Math.cos(startAngle);
        const startY = 90 + 68 * Math.sin(startAngle);
        const endX = 90 + 68 * Math.cos(endAngle);
        const endY = 90 + 68 * Math.sin(endAngle);
        const path =
            angle >= Math.PI * 2 - 0.000001
                ? 'M 90 22 A 68 68 0 1 1 90 158 A 68 68 0 1 1 90 22 Z'
                : `M 90 90 L ${startX} ${startY} A 68 68 0 ${angle > Math.PI ? 1 : 0} 1 ${endX} ${endY} Z`;

        offset += angle;
        return { ...item, path };
    });
});

const averageMax = computed(() => niceScale(props.averageDailyProduction.map((item) => item.value)));
const salesMax = computed(() => niceScale(props.milkSoldTrend.map((item) => item.value)));
const productionMax = computed(() => niceScale(props.productionTrend.map((item) => item.value)));

const averageBars = computed(() =>
    props.averageDailyProduction.map((item, index) => {
        const slot = chartWidth / Math.max(props.averageDailyProduction.length, 1);
        const height = (item.value / averageMax.value) * chartHeight;

        return {
            ...item,
            x: chartLeft + index * slot + (slot - Math.min(42, slot * 0.58)) / 2,
            y: chartBottom - height,
            width: Math.min(42, slot * 0.58),
            height,
        };
    }),
);

const salesBars = computed(() =>
    props.milkSoldTrend.map((item, index) => {
        const slot = chartWidth / Math.max(props.milkSoldTrend.length, 1);
        const height = (item.value / salesMax.value) * chartHeight;

        return {
            ...item,
            x: chartLeft + index * slot + (slot - Math.min(54, slot * 0.58)) / 2,
            y: chartBottom - height,
            width: Math.min(54, slot * 0.58),
            height,
        };
    }),
);

const productionPoints = computed(() =>
    props.productionTrend.map((item, index) => ({
        ...item,
        x: chartLeft + (index * chartWidth) / Math.max(props.productionTrend.length - 1, 1),
        y: chartBottom - (item.value / productionMax.value) * chartHeight,
    })),
);

const productionLine = computed(() => productionPoints.value.map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`).join(' '));

const productionArea = computed(() => {
    const points = productionPoints.value;
    if (points.length === 0) return '';

    return `${productionLine.value} L ${points[points.length - 1].x} ${chartBottom} L ${points[0].x} ${chartBottom} Z`;
});

const productionDateTicks = computed(() => {
    const lastIndex = props.productionTrend.length - 1;
    if (lastIndex < 0) return [];

    return [0, 5, 10, 15, 20, 25, lastIndex]
        .filter((index, position, indexes) => index <= lastIndex && indexes.indexOf(index) === position)
        .map((index) => ({
            x: chartLeft + (index * chartWidth) / Math.max(lastIndex, 1),
            label: props.productionTrend[index].label,
            anchor: index === 0 ? 'start' : index === lastIndex ? 'end' : 'middle',
        }));
});

function niceScale(values: number[]): number {
    const maximum = Math.max(...values, 0);
    return Math.max(5, Math.ceil(maximum / 5) * 5);
}

function gridY(value: number, maximum: number): number {
    return chartBottom - (value / maximum) * chartHeight;
}

function formatNumber(value: number): string {
    return new Intl.NumberFormat('en').format(value);
}

function formatLitres(value: number): string {
    return new Intl.NumberFormat('en', { maximumFractionDigits: 1 }).format(value);
}

function formatAxisValue(value: number): string {
    return new Intl.NumberFormat('en', { maximumFractionDigits: 1 }).format(value);
}
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="w-full space-y-5 px-4 py-5 sm:px-6 lg:px-8">
            <header class="relative flex min-h-11 items-center justify-center gap-2 rounded-lg bg-farm-primary px-4 py-3 text-white shadow-sm">
                <Milk class="h-5 w-5 shrink-0" aria-hidden="true" />
                <h1 class="text-center text-sm font-semibold sm:text-base">MUHOKO DAIRY FARM - Dashboard</h1>
                <span class="absolute right-4 hidden text-xs font-medium text-white sm:block">{{ asOf }}</span>
            </header>

            <section aria-label="Farm statistics" class="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-4 xl:grid-cols-6">
                <article
                    v-for="card in statCards"
                    :key="card.label"
                    class="flex min-h-24 min-w-0 flex-col items-center justify-center rounded-xl border border-slate-200/80 bg-white px-2 py-3 text-center shadow-sm transition-shadow hover:shadow-md sm:px-3"
                >
                    <component :is="card.icon" class="mb-1.5 h-5 w-5" :class="card.color" aria-hidden="true" />
                    <p class="text-lg font-semibold leading-tight tracking-tight text-farm-primary sm:text-xl">{{ card.value }}</p>
                    <p class="mt-1 text-[9px] font-medium uppercase leading-tight text-slate-500 sm:text-[10px]">{{ card.label }}</p>
                </article>
            </section>

            <section aria-label="Farm charts" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <article class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                    <header class="flex items-center gap-2 bg-farm-primary px-4 py-2.5 text-white">
                        <ChartPie class="h-4 w-4" aria-hidden="true" />
                        <h2 class="text-sm font-semibold">Herd Distribution</h2>
                    </header>
                    <div class="flex flex-col items-center gap-4 p-4 sm:flex-row sm:justify-center sm:gap-8">
                        <div class="h-40 w-40 shrink-0">
                            <svg viewBox="0 0 180 180" class="h-full w-full" role="img" aria-label="Herd distribution pie chart">
                                <path
                                    v-for="segment in herdSegments"
                                    :key="segment.label"
                                    :d="segment.path"
                                    :fill="segment.color"
                                    stroke="#ffffff"
                                    stroke-width="1"
                                />
                            </svg>
                        </div>
                        <ul class="grid w-full max-w-xs grid-cols-2 gap-x-4 gap-y-2">
                            <li v-for="item in herdDistribution" :key="item.label" class="flex items-center gap-2 text-xs">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: item.color }"></span>
                                <span class="min-w-0 flex-1 truncate text-slate-600">{{ item.label }}</span>
                                <span class="font-semibold tabular-nums text-slate-900">{{ formatNumber(item.value) }}</span>
                            </li>
                            <li v-if="herdDistribution.length === 0" class="col-span-2 text-sm text-slate-500">No herd records yet.</li>
                        </ul>
                    </div>
                </article>

                <article class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                    <header class="flex items-center gap-2 bg-farm-primary px-4 py-2.5 text-white">
                        <ChartColumnIncreasing class="h-4 w-4" aria-hidden="true" />
                        <h2 class="text-sm font-semibold">Average Daily Milk Production (This Month)</h2>
                    </header>
                    <div class="px-3 pb-3 pt-2">
                        <svg
                            viewBox="0 0 720 230"
                            class="h-44 w-full overflow-visible"
                            role="img"
                            aria-label="Average daily milk production by cow this month in litres"
                        >
                            <g v-for="tick in 5" :key="tick">
                                <line
                                    :x1="chartLeft"
                                    :x2="chartRight"
                                    :y1="gridY(((tick - 1) * averageMax) / 4, averageMax)"
                                    :y2="gridY(((tick - 1) * averageMax) / 4, averageMax)"
                                    stroke="#6c757d"
                                    stroke-opacity="0.3"
                                    stroke-dasharray="3 5"
                                />
                                <text
                                    x="38"
                                    :y="gridY(((tick - 1) * averageMax) / 4, averageMax) + 4"
                                    text-anchor="end"
                                    class="fill-slate-400 text-[11px]"
                                >
                                    {{ formatAxisValue(((tick - 1) * averageMax) / 4) }}
                                </text>
                            </g>
                            <g v-for="bar in averageBars" :key="bar.label">
                                <rect :x="bar.x" :y="bar.y" :width="bar.width" :height="bar.height" rx="3" fill="#0dcaf0" />
                                <text :x="bar.x + bar.width / 2" y="207" text-anchor="middle" class="fill-slate-500 text-[10px]">
                                    {{ bar.label }}
                                </text>
                            </g>
                        </svg>
                    </div>
                </article>

                <article class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                    <header class="flex items-center gap-2 bg-farm-primary px-4 py-2.5 text-white">
                        <ChartLine class="h-4 w-4" aria-hidden="true" />
                        <h2 class="text-sm font-semibold">Daily Production Trend (Last 30 Days)</h2>
                    </header>
                    <div class="p-3">
                        <svg
                            viewBox="0 0 720 230"
                            class="h-44 w-full overflow-visible"
                            role="img"
                            aria-label="Milk production trend for the last 30 days in litres"
                        >
                            <defs>
                                <linearGradient id="production-fill" x1="0" x2="0" y1="0" y2="1">
                                    <stop offset="0%" stop-color="#0dcaf0" stop-opacity="0.2" />
                                    <stop offset="100%" stop-color="#0dcaf0" stop-opacity="0.01" />
                                </linearGradient>
                            </defs>
                            <g v-for="tick in 5" :key="tick">
                                <line
                                    :x1="chartLeft"
                                    :x2="chartRight"
                                    :y1="gridY(((tick - 1) * productionMax) / 4, productionMax)"
                                    :y2="gridY(((tick - 1) * productionMax) / 4, productionMax)"
                                    stroke="#6c757d"
                                    stroke-opacity="0.3"
                                    stroke-dasharray="3 5"
                                />
                                <text
                                    x="38"
                                    :y="gridY(((tick - 1) * productionMax) / 4, productionMax) + 4"
                                    text-anchor="end"
                                    class="fill-slate-400 text-[11px]"
                                >
                                    {{ formatAxisValue(((tick - 1) * productionMax) / 4) }}
                                </text>
                            </g>
                            <path v-if="productionTrend.length > 0" :d="productionArea" fill="url(#production-fill)" />
                            <path
                                v-if="productionTrend.length > 0"
                                :d="productionLine"
                                fill="none"
                                stroke="#0dcaf0"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="3"
                            />
                            <circle v-for="point in productionPoints" :key="point.date" :cx="point.x" :cy="point.y" r="2.5" fill="#0dcaf0" />
                            <text
                                v-for="tick in productionDateTicks"
                                :key="tick.label"
                                :x="tick.x"
                                y="207"
                                :text-anchor="tick.anchor"
                                class="fill-slate-500 text-[11px]"
                            >
                                {{ tick.label }}
                            </text>
                        </svg>
                    </div>
                </article>

                <article class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                    <header class="flex items-center gap-2 bg-farm-primary px-4 py-2.5 text-white">
                        <ChartNoAxesCombined class="h-4 w-4" aria-hidden="true" />
                        <h2 class="text-sm font-semibold">Total Monthly Milk Sold (Last 6 Months)</h2>
                    </header>
                    <div class="p-3">
                        <svg
                            viewBox="0 0 720 230"
                            class="h-44 w-full overflow-visible"
                            role="img"
                            aria-label="Milk sold by month in litres for the last six months"
                        >
                            <g v-for="tick in 5" :key="tick">
                                <line
                                    :x1="chartLeft"
                                    :x2="chartRight"
                                    :y1="gridY(((tick - 1) * salesMax) / 4, salesMax)"
                                    :y2="gridY(((tick - 1) * salesMax) / 4, salesMax)"
                                    stroke="#6c757d"
                                    stroke-opacity="0.3"
                                    stroke-dasharray="3 5"
                                />
                                <text
                                    x="38"
                                    :y="gridY(((tick - 1) * salesMax) / 4, salesMax) + 4"
                                    text-anchor="end"
                                    class="fill-slate-400 text-[11px]"
                                >
                                    {{ formatAxisValue(((tick - 1) * salesMax) / 4) }}
                                </text>
                            </g>
                            <g v-for="bar in salesBars" :key="bar.label">
                                <rect :x="bar.x" :y="bar.y" :width="bar.width" :height="bar.height" rx="3" fill="#0d6efd" />
                                <text :x="bar.x + bar.width / 2" y="207" text-anchor="middle" class="fill-slate-500 text-xs">{{ bar.label }}</text>
                            </g>
                        </svg>
                    </div>
                </article>
            </section>
        </main>
    </AppLayout>
</template>
