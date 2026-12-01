<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import ConfirmDeleteModal from '@/components/Modals/ConfirmDeleteModal.vue';
import MilkRecordModal from '@/components/Modals/MilkRecordModal.vue';
import MilkSoldModal from '@/components/Modals/MilkSoldModal.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface MilkStats {
    today: number;
    month: number;
    lactating: number;
    averagePerCow: number;
    efficiency: number;
}

interface MilkRow {
    id: number;
    date: string;
    cow?: string;
    tag?: string;
    amount: number;
    notes: string | null;
    updated?: string | null;
}

interface MilkPaginator {
    data: MilkRow[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
}

interface ChartPoint {
    label: string;
    value: number;
}

const props = defineProps<{
    type: 'production' | 'sales';
    asOf: string;
    today: string;
    lactatingCows: { id: number; tag: string; name: string | null }[];
    stats: MilkStats;
    records: MilkPaginator;
    chart: ChartPoint[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Milk Records', href: '/milk-records' },
    { title: props.type === 'production' ? 'Production' : 'Sales', href: `/milk-records?type=${props.type}` },
];
const showProductionModal = ref(false);
const showSalesModal = ref(false);
const deleting = ref<{ itemName: string; deleteUrl: string } | null>(null);

function requestDelete(record: MilkRow): void {
    deleting.value = {
        itemName: `${props.type === 'production' ? 'Production' : 'Sales'} record (${record.date})`,
        deleteUrl: props.type === 'production' ? route('milk-records.destroy', record.id) : route('milk-sales.destroy', record.id),
    };
}

const chartLeft = 48;
const chartRight = 704;
const chartTop = 22;
const chartBottom = 178;
const chartHeight = chartBottom - chartTop;
const chartWidth = chartRight - chartLeft;

const statCards = computed(() => {
    if (props.type === 'production') {
        return [
            { label: "Today's production", value: `${formatLitres(props.stats.today)} L`, note: 'Milk collected today', color: 'bg-farm-info' },
            { label: 'This month', value: `${formatLitres(props.stats.month)} L`, note: 'Milk collected this month', color: 'bg-farm-info' },
            { label: 'Lactating cows', value: formatNumber(props.stats.lactating), note: 'Currently producing', color: 'bg-farm-info' },
            {
                label: 'Average per cow',
                value: `${formatLitres(props.stats.averagePerCow)} L`,
                note: 'Today per lactating cow',
                color: 'bg-farm-info',
            },
        ];
    }

    return [
        { label: "Today's sales", value: `${formatLitres(props.stats.today)} L`, note: 'Milk sold today', color: 'bg-farm-info' },
        { label: 'This month', value: `${formatLitres(props.stats.month)} L`, note: 'Milk sold this month', color: 'bg-farm-info' },
        { label: 'Sales efficiency', value: `${formatLitres(props.stats.efficiency)}%`, note: 'Monthly sales ÷ production', color: 'bg-farm-info' },
    ];
});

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

const bars = computed(() =>
    props.chart.map((point, index) => {
        const slot = chartWidth / Math.max(props.chart.length, 1);
        const width = Math.min(60, slot * 0.58);
        const height = (point.value / chartMax.value) * chartHeight;

        return {
            ...point,
            x: chartLeft + index * slot + (slot - width) / 2,
            y: chartBottom - height,
            width,
            height,
        };
    }),
);

const dateTicks = computed(() => {
    const lastIndex = props.chart.length - 1;
    if (lastIndex < 0) return [];

    const indexes = props.type === 'production' ? [0, 5, 10, 15, 20, 25, lastIndex] : props.chart.map((_, index) => index);

    return indexes
        .filter((index, position, all) => index <= lastIndex && all.indexOf(index) === position)
        .map((index) => ({
            x: chartLeft + (index * chartWidth) / Math.max(lastIndex, 1),
            label: props.chart[index].label,
            anchor: index === 0 ? 'start' : index === lastIndex ? 'end' : 'middle',
        }));
});

function gridY(value: number): number {
    return chartBottom - (value / chartMax.value) * chartHeight;
}

function formatNumber(value: number): string {
    return new Intl.NumberFormat('en').format(value);
}

function formatLitres(value: number): string {
    return new Intl.NumberFormat('en', { maximumFractionDigits: 1 }).format(value);
}

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›');
}
</script>

<template>
    <Head title="Milk Records" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="w-full space-y-5 px-4 py-4 sm:px-6 lg:px-8">
            <header class="flex flex-col justify-between gap-3 rounded-lg bg-farm-primary px-4 py-3 text-white shadow-sm sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white">Milk management</p>
                    <h1 class="mt-1 text-2xl font-semibold tracking-tight text-white">Milk Records</h1>
                    <p class="mt-1 text-sm text-white">Track daily production and milk sales.</p>
                </div>
                <div class="flex flex-col gap-2 self-start sm:flex-row sm:items-center sm:self-auto">
                    <div class="rounded-lg border border-white px-3.5 py-2 text-sm text-white">
                        {{ asOf }}
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-xl bg-farm-success px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-90"
                        @click="type === 'production' ? (showProductionModal = true) : (showSalesModal = true)"
                    >
                        {{ type === 'production' ? 'Add Production Record' : 'Add Sales Record' }}
                    </button>
                </div>
            </header>

            <nav aria-label="Milk record sections" class="flex gap-6 border-b border-slate-200">
                <Link
                    v-for="tab in [
                        { key: 'production', label: 'Production' },
                        { key: 'sales', label: 'Sales' },
                    ]"
                    :key="tab.key"
                    :href="route('milk-records.index', { type: tab.key })"
                    class="border-b-2 px-1 pb-3 text-sm font-medium transition"
                    :class="
                        type === tab.key
                            ? 'border-farm-primary text-farm-primary'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700'
                    "
                    :aria-current="type === tab.key ? 'page' : undefined"
                >
                    {{ tab.label }}
                </Link>
            </nav>

            <section
                aria-label="Milk record statistics"
                class="grid grid-cols-2 gap-2 sm:gap-4"
                :class="type === 'production' ? 'xl:grid-cols-4' : 'xl:grid-cols-3'"
            >
                <article
                    v-for="card in statCards"
                    :key="card.label"
                    class="min-w-0 rounded-2xl border border-t-4 border-slate-200/80 border-t-farm-info bg-white p-3 shadow-sm sm:p-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ card.label }}</p>
                            <p class="mt-2 break-words text-2xl font-semibold tracking-tight text-farm-dark sm:mt-3 sm:text-3xl">{{ card.value }}</p>
                            <p class="mt-1 text-[11px] text-slate-500 sm:text-xs">{{ card.note }}</p>
                        </div>
                        <span class="mt-1 h-3 w-3 shrink-0 rounded-full" :class="card.color"></span>
                    </div>
                </article>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-5">
                    <h2 class="text-base font-semibold text-farm-primary">{{ type === 'production' ? 'Daily production' : 'Milk sold by month' }}</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ type === 'production' ? 'Litres collected over the last 30 days' : 'Litres sold over the last six months' }}
                    </p>
                </div>
                <div class="overflow-hidden">
                    <svg
                        v-if="type === 'production'"
                        viewBox="0 0 720 230"
                        class="h-56 w-full overflow-visible"
                        role="img"
                        aria-label="Daily milk production chart for the last 30 days"
                    >
                        <defs>
                            <linearGradient id="milk-production-fill" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="#0dcaf0" stop-opacity="0.2" />
                                <stop offset="100%" stop-color="#0dcaf0" stop-opacity="0.01" />
                            </linearGradient>
                        </defs>
                        <g v-for="tick in 5" :key="tick">
                            <line
                                :x1="chartLeft"
                                :x2="chartRight"
                                :y1="gridY(((tick - 1) * chartMax) / 4)"
                                :y2="gridY(((tick - 1) * chartMax) / 4)"
                                stroke="#6c757d"
                                stroke-opacity="0.3"
                                stroke-dasharray="3 5"
                            />
                            <text x="38" :y="gridY(((tick - 1) * chartMax) / 4) + 4" text-anchor="end" class="fill-slate-400 text-[11px]">
                                {{ formatLitres(((tick - 1) * chartMax) / 4) }}
                            </text>
                        </g>
                        <path v-if="chartPoints.length > 0" :d="areaPath" fill="url(#milk-production-fill)" />
                        <path
                            v-if="chartPoints.length > 0"
                            :d="linePath"
                            fill="none"
                            stroke="#0dcaf0"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="3"
                        />
                        <circle
                            v-for="(point, index) in chartPoints"
                            :key="`${point.label}-${index}`"
                            :cx="point.x"
                            :cy="point.y"
                            r="2.5"
                            fill="#0dcaf0"
                        />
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
                    <svg
                        v-else
                        viewBox="0 0 720 230"
                        class="h-56 w-full overflow-visible"
                        role="img"
                        aria-label="Milk sales chart for the last six months"
                    >
                        <g v-for="tick in 5" :key="tick">
                            <line
                                :x1="chartLeft"
                                :x2="chartRight"
                                :y1="gridY(((tick - 1) * chartMax) / 4)"
                                :y2="gridY(((tick - 1) * chartMax) / 4)"
                                stroke="#6c757d"
                                stroke-opacity="0.3"
                                stroke-dasharray="3 5"
                            />
                            <text x="38" :y="gridY(((tick - 1) * chartMax) / 4) + 4" text-anchor="end" class="fill-slate-400 text-[11px]">
                                {{ formatLitres(((tick - 1) * chartMax) / 4) }}
                            </text>
                        </g>
                        <g v-for="bar in bars" :key="bar.label">
                            <rect :x="bar.x" :y="bar.y" :width="bar.width" :height="bar.height" rx="7" fill="#fd7e14" />
                            <text :x="bar.x + bar.width / 2" y="207" text-anchor="middle" class="fill-slate-500 text-xs">{{ bar.label }}</text>
                        </g>
                    </svg>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="text-base font-semibold text-farm-primary">
                            {{ type === 'production' ? 'Production records' : 'Sales records' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Showing {{ records.from ?? 0 }}–{{ records.to ?? 0 }} of {{ records.total }} records
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="farm-table min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                            <tr v-if="type === 'production'">
                                <th scope="col" class="whitespace-nowrap px-2 py-3.5 font-semibold sm:px-6">Date</th>
                                <th scope="col" class="px-2 py-3.5 font-semibold sm:px-6">Cow</th>
                                <th scope="col" class="hidden whitespace-nowrap px-2 py-3.5 font-semibold sm:table-cell sm:px-6">Tag</th>
                                <th scope="col" class="whitespace-nowrap px-2 py-3.5 font-semibold sm:px-6">Amount</th>
                                <th scope="col" class="hidden px-2 py-3.5 font-semibold md:table-cell md:px-6">Notes</th>
                                <th scope="col" class="px-2 py-3.5 text-right font-semibold sm:px-6">Actions</th>
                            </tr>
                            <tr v-else>
                                <th scope="col" class="whitespace-nowrap px-2 py-3.5 font-semibold sm:px-6">Date</th>
                                <th scope="col" class="whitespace-nowrap px-2 py-3.5 font-semibold sm:px-6">Amount</th>
                                <th scope="col" class="hidden px-2 py-3.5 font-semibold md:table-cell md:px-6">Notes</th>
                                <th scope="col" class="hidden whitespace-nowrap px-2 py-3.5 font-semibold sm:table-cell sm:px-6">Updated</th>
                                <th scope="col" class="px-2 py-3.5 text-right font-semibold sm:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="record in records.data" :key="record.id" class="hover:bg-slate-50/70">
                                <template v-if="type === 'production'">
                                    <td class="whitespace-nowrap px-2 py-4 text-slate-600 sm:px-6">{{ record.date }}</td>
                                    <td class="whitespace-nowrap px-2 py-4 font-medium text-slate-900 sm:px-6">{{ record.cow || '—' }}</td>
                                    <td class="hidden whitespace-nowrap px-2 py-4 text-slate-600 sm:table-cell sm:px-6">{{ record.tag || '—' }}</td>
                                    <td class="whitespace-nowrap px-2 py-4 font-medium tabular-nums text-slate-900 sm:px-6">
                                        {{ formatLitres(record.amount) }} L
                                    </td>
                                    <td class="hidden min-w-48 px-2 py-4 text-slate-600 md:table-cell md:px-6">{{ record.notes || '—' }}</td>
                                    <td class="whitespace-nowrap px-2 py-4 text-right sm:px-6">
                                        <button
                                            type="button"
                                            :aria-label="`Delete production record for ${record.date}`"
                                            class="rounded-lg bg-farm-danger p-2 text-white hover:brightness-90"
                                            @click="requestDelete(record)"
                                        >
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </td>
                                </template>
                                <template v-else>
                                    <td class="whitespace-nowrap px-2 py-4 text-slate-600 sm:px-6">{{ record.date }}</td>
                                    <td class="whitespace-nowrap px-2 py-4 font-medium tabular-nums text-slate-900 sm:px-6">
                                        {{ formatLitres(record.amount) }} L
                                    </td>
                                    <td class="hidden min-w-48 px-2 py-4 text-slate-600 md:table-cell md:px-6">{{ record.notes || '—' }}</td>
                                    <td class="hidden whitespace-nowrap px-2 py-4 text-slate-600 sm:table-cell sm:px-6">
                                        {{ record.updated || '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-2 py-4 text-right sm:px-6">
                                        <button
                                            type="button"
                                            :aria-label="`Delete milk sale for ${record.date}`"
                                            class="rounded-lg bg-farm-danger p-2 text-white hover:brightness-90"
                                            @click="requestDelete(record)"
                                        >
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </td>
                                </template>
                            </tr>
                            <tr v-if="records.data.length === 0">
                                <td :colspan="type === 'production' ? 6 : 5" class="px-6 py-14 text-center">
                                    <p class="font-medium text-slate-700">No {{ type === 'production' ? 'production' : 'sales' }} records yet</p>
                                    <p class="mt-1 text-sm text-slate-500">Records will appear here when they are added.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="flex flex-col gap-3 border-t border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-slate-500">Page {{ records.current_page }} of {{ records.last_page }}</p>
                    <nav aria-label="Pagination" class="flex flex-wrap justify-end gap-1">
                        <template v-for="(link, index) in records.links" :key="`${index}-${link.label}`">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="min-w-9 rounded-lg px-3 py-2 text-center text-sm transition"
                                :class="link.active ? 'bg-farm-primary font-semibold text-white' : 'text-slate-600 hover:bg-slate-100'"
                                :aria-current="link.active ? 'page' : undefined"
                            >
                                {{ paginationLabel(link.label) }}
                            </Link>
                            <span v-else class="min-w-9 cursor-not-allowed rounded-lg px-3 py-2 text-center text-sm text-slate-300">
                                {{ paginationLabel(link.label) }}
                            </span>
                        </template>
                    </nav>
                </footer>
            </section>
            <MilkRecordModal
                :show="showProductionModal"
                :animals="lactatingCows"
                :today="today"
                @close="showProductionModal = false"
            />
            <MilkSoldModal :show="showSalesModal" :today="today" @close="showSalesModal = false" />
            <ConfirmDeleteModal
                v-if="deleting"
                :show="!!deleting"
                :item-name="deleting.itemName"
                :delete-url="deleting.deleteUrl"
                @close="deleting = null"
            />
        </main>
    </AppLayout>
</template>
