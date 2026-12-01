<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { ChartSpline, CircleCheck, TrendingDown, TrendingUp, Users } from 'lucide-vue-next';
import { computed } from 'vue';

interface ChartPoint {
    date: string;
    label: string;
    value: number;
}

interface PerformanceCow {
    id: number;
    cow: string;
    tag: string;
    lactationNumber: number;
    average: number;
    peak: number;
    lowest: number;
    trend: string;
    status: 'Improving' | 'Stable' | 'Declining';
    performance: number;
}

const props = defineProps<{
    asOf: string;
    summary: { improving: number; stable: number; declining: number; total: number };
    chart: ChartPoint[];
    cows: PerformanceCow[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Lactation Performance', href: route('lactation-performance.index') }];
const chartLeft = 48;
const chartRight = 704;
const chartTop = 22;
const chartBottom = 178;
const chartHeight = chartBottom - chartTop;
const chartWidth = chartRight - chartLeft;

const cards = computed(() => [
    { label: 'Improving', value: props.summary.improving, icon: TrendingUp, color: 'text-emerald-600', border: 'border-t-emerald-500' },
    { label: 'Stable', value: props.summary.stable, icon: CircleCheck, color: 'text-blue-600', border: 'border-t-blue-500' },
    { label: 'Declining', value: props.summary.declining, icon: TrendingDown, color: 'text-amber-600', border: 'border-t-amber-500' },
    { label: 'Total cows', value: props.summary.total, icon: Users, color: 'text-farm-primary', border: 'border-t-farm-primary' },
]);

const chartMax = computed(() => {
    const maximum = Math.max(...props.chart.map((point) => point.value), 0);
    return Math.max(5, Math.ceil(maximum / 5) * 5);
});

const chartPoints = computed(() =>
    props.chart.map((point, index) => ({
        ...point,
        x: chartLeft + (index * chartWidth) / Math.max(props.chart.length - 1, 1),
        y: chartBottom - (point.value / chartMax.value) * chartHeight,
    })),
);

const linePath = computed(() => chartPoints.value.map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`).join(' '));
const areaPath = computed(() => {
    const points = chartPoints.value;
    if (points.length === 0) return '';

    return `${linePath.value} L ${points[points.length - 1].x} ${chartBottom} L ${points[0].x} ${chartBottom} Z`;
});

const dateTicks = computed(() => {
    const lastIndex = props.chart.length - 1;
    if (lastIndex < 0) return [];

    return [0, 5, 10, 15, 20, 25, lastIndex]
        .filter((index, position, indexes) => index <= lastIndex && indexes.indexOf(index) === position)
        .map((index) => ({
            x: chartLeft + (index * chartWidth) / Math.max(lastIndex, 1),
            label: props.chart[index].label,
            anchor: index === 0 ? 'start' : index === lastIndex ? 'end' : 'middle',
        }));
});

function gridY(value: number): number {
    return chartBottom - (value / chartMax.value) * chartHeight;
}

function formatLitres(value: number): string {
    return new Intl.NumberFormat('en', { maximumFractionDigits: 1 }).format(value);
}

function statusClass(status: PerformanceCow['status']): string {
    if (status === 'Improving') return 'bg-emerald-100 text-emerald-800';
    if (status === 'Declining') return 'bg-amber-100 text-amber-800';
    return 'bg-blue-100 text-blue-800';
}

function performanceClass(value: number): string {
    if (value >= 70) return 'bg-emerald-500';
    if (value >= 40) return 'bg-amber-500';
    return 'bg-rose-500';
}
</script>

<template>
    <Head title="Lactation Performance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="w-full space-y-5 px-4 py-4 sm:px-6 lg:px-8">
            <header
                class="flex flex-col justify-between gap-3 rounded-xl bg-farm-primary px-4 py-4 text-white shadow-sm sm:flex-row sm:items-center sm:px-6"
            >
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white">Herd analytics</p>
                    <h1 class="mt-1 text-2xl font-semibold tracking-tight text-white">Lactation Performance</h1>
                    <p class="mt-1 text-sm text-white">Compare recent milk output and production trends for lactating cows.</p>
                </div>
                <span class="self-start rounded-lg border border-white/50 px-3.5 py-2 text-sm text-white sm:self-auto">{{ asOf }}</span>
            </header>

            <section aria-label="Lactation performance summary" class="grid grid-cols-2 gap-2 sm:gap-4 xl:grid-cols-4">
                <article
                    v-for="card in cards"
                    :key="card.label"
                    class="min-w-0 rounded-2xl border border-t-4 border-slate-200/80 bg-white p-3 shadow-sm sm:p-5"
                    :class="card.border"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ card.label }}</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight text-farm-dark sm:text-3xl">{{ card.value }}</p>
                        </div>
                        <component :is="card.icon" class="h-5 w-5 shrink-0" :class="card.color" aria-hidden="true" />
                    </div>
                </article>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-center gap-2">
                    <ChartSpline class="h-5 w-5 text-farm-primary" aria-hidden="true" />
                    <div>
                        <h2 class="text-base font-semibold text-farm-primary">Daily milk production</h2>
                        <p class="text-sm text-slate-500">Combined production from lactating cows over the last 30 days.</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <svg
                        viewBox="0 0 720 230"
                        class="h-52 w-full min-w-[620px] overflow-visible"
                        role="img"
                        aria-label="Combined daily milk production chart for the last 30 days"
                    >
                        <defs>
                            <linearGradient id="lactation-performance-fill" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="#198754" stop-opacity="0.2" />
                                <stop offset="100%" stop-color="#198754" stop-opacity="0.01" />
                            </linearGradient>
                        </defs>
                        <g v-for="tick in 5" :key="tick">
                            <line
                                :x1="chartLeft"
                                :x2="chartRight"
                                :y1="gridY(((tick - 1) * chartMax) / 4)"
                                :y2="gridY(((tick - 1) * chartMax) / 4)"
                                stroke="#64748b"
                                stroke-opacity="0.25"
                                stroke-dasharray="3 5"
                            />
                            <text x="38" :y="gridY(((tick - 1) * chartMax) / 4) + 4" text-anchor="end" class="fill-slate-400 text-[11px]">
                                {{ formatLitres(((tick - 1) * chartMax) / 4) }}
                            </text>
                        </g>
                        <path v-if="chartPoints.length" :d="areaPath" fill="url(#lactation-performance-fill)" />
                        <path
                            v-if="chartPoints.length"
                            :d="linePath"
                            fill="none"
                            stroke="#198754"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="3"
                        />
                        <circle v-for="point in chartPoints" :key="point.date" :cx="point.x" :cy="point.y" r="2.5" fill="#198754" />
                        <text
                            v-for="tick in dateTicks"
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
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="px-5 py-4 sm:px-6">
                    <h2 class="text-base font-semibold text-farm-primary">Cow performance</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Average, peak, and lowest recorded daily output over the last 30 days. Trend compares the most recent 7 days with the prior 7
                        days; performance is relative to the highest average.
                    </p>
                </div>
                <div class="overflow-x-auto">
                    <table class="farm-table min-w-[900px] divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                            <tr>
                                <th scope="col" class="px-4 py-3.5 font-semibold sm:px-6">Cow</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold">Lactation #</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold">Avg / day</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold">Peak</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold">Lowest</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold">Trend</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3.5 font-semibold">Performance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="cow in cows" :key="cow.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 sm:px-6">
                                    <Link :href="route('animals.show', cow.id)" class="font-semibold text-farm-primary hover:underline">{{
                                        cow.cow
                                    }}</Link>
                                    <div class="text-xs text-slate-500">{{ cow.tag }}</div>
                                </td>
                                <td class="px-4 py-3.5 tabular-nums text-slate-700">#{{ cow.lactationNumber }}</td>
                                <td class="px-4 py-3.5 font-semibold tabular-nums text-slate-900">{{ formatLitres(cow.average) }} L</td>
                                <td class="px-4 py-3.5 tabular-nums text-slate-700">{{ formatLitres(cow.peak) }} L</td>
                                <td class="px-4 py-3.5 tabular-nums text-slate-700">{{ formatLitres(cow.lowest) }} L</td>
                                <td
                                    class="px-4 py-3.5 font-medium tabular-nums"
                                    :class="
                                        cow.status === 'Improving'
                                            ? 'text-emerald-700'
                                            : cow.status === 'Declining'
                                              ? 'text-amber-700'
                                              : 'text-blue-700'
                                    "
                                >
                                    {{ cow.trend }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="statusClass(cow.status)">{{
                                        cow.status
                                    }}</span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 w-24 overflow-hidden rounded-full bg-slate-100">
                                            <div
                                                class="h-full rounded-full transition-all"
                                                :class="performanceClass(cow.performance)"
                                                :style="{ width: `${cow.performance}%` }"
                                            ></div>
                                        </div>
                                        <span class="text-xs tabular-nums text-slate-500">{{ cow.performance }}%</span>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="cows.length === 0">
                                <td colspan="8" class="px-6 py-10 text-center text-sm text-slate-500">No lactating cows are currently recorded.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </AppLayout>
</template>
