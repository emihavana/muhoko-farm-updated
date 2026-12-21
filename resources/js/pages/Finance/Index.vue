<script setup lang="ts">
import ConfirmDeleteModal from '@/components/Modals/ConfirmDeleteModal.vue';
import TransactionFormModal from '@/components/Modals/TransactionFormModal.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { ChartColumnIncreasing, Download, FileSpreadsheet, Plus, Search, Wallet } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface CategoryOption {
    id: number;
    name: string;
    type: 'Money In' | 'Sales' | 'Expense';
}

interface TransactionRow {
    id: number;
    date: string;
    type: 'Money In' | 'Sales' | 'Expense';
    category: string;
    description: string | null;
    units: number | null;
    unitCost: number | null;
    amount: number;
}

interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface TransactionPaginator {
    data: TransactionRow[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PageLink[];
}

interface IncomeSource {
    name: string;
    color: string;
    values: { label: string; value: number }[];
}

const props = defineProps<{
    section: 'overview' | 'transactions';
    asOf: string;
    monthLabel: string;
    today: string;
    categories: CategoryOption[];
    filters: { start_date: string; end_date: string; category_id: number | null };
    transactions: TransactionPaginator;
    overview: {
        summary: {
            totalIncome: number;
            totalExpenses: number;
            runningBalance: number;
            broughtForward: number;
            ownerFunding: number;
            farmSales: number;
        };
        expenses: { category: string; amount: number }[];
        incomeMonths: string[];
        incomeSources: IncomeSource[];
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Finance', href: route('finance.index') }];
const showTransactionModal = ref(false);
const deleting = ref<{ itemName: string; deleteUrl: string } | null>(null);
const startDate = ref(props.filters.start_date);
const endDate = ref(props.filters.end_date);
const categoryId = ref(props.filters.category_id?.toString() ?? '');
const chartLeft = 58;
const chartRight = 700;
const chartTop = 24;
const chartBottom = 194;
const chartHeight = chartBottom - chartTop;
const chartWidth = chartRight - chartLeft;

const summaryCards = computed(() => [
    { label: 'Total Income', value: props.overview.summary.totalIncome, color: 'text-blue-700', note: '' },
    { label: 'Total Expenses', value: props.overview.summary.totalExpenses, color: 'text-red-600', note: '' },
    {
        label: 'Running Balance',
        value: props.overview.summary.runningBalance,
        color: props.overview.summary.runningBalance < 0 ? 'text-red-600' : 'text-emerald-600',
        note: `As of ${props.asOf} · Brought forward ${formatMoney(props.overview.summary.broughtForward)}`,
    },
    { label: 'Owner Funding', value: props.overview.summary.ownerFunding, color: 'text-blue-700', note: '' },
    { label: 'Farm Sales', value: props.overview.summary.farmSales, color: 'text-blue-700', note: '' },
]);

const expenseMax = computed(() => chartScale(props.overview.expenses.map((item) => item.amount)));
const expenseBars = computed(() =>
    props.overview.expenses.map((item, index) => {
        const slot = chartWidth / Math.max(props.overview.expenses.length, 1);
        const width = Math.min(86, slot * 0.6);
        const height = (item.amount / expenseMax.value) * chartHeight;

        return {
            ...item,
            x: chartLeft + index * slot + (slot - width) / 2,
            y: chartBottom - height,
            width,
            height,
        };
    }),
);

const incomeMax = computed(() => chartScale(props.overview.incomeSources.flatMap((source) => source.values.map((item) => item.value))));
const incomeBars = computed(() => {
    const sources = props.overview.incomeSources;
    const months = props.overview.incomeMonths;
    const groupWidth = chartWidth / Math.max(months.length, 1);
    const barWidth = Math.min(18, groupWidth / Math.max(sources.length + 1, 2));

    return months.flatMap((label, monthIndex) => {
        const groupStart = chartLeft + monthIndex * groupWidth;
        const groupBarsWidth = barWidth * sources.length;
        const startX = groupStart + (groupWidth - groupBarsWidth) / 2;

        return sources.map((source, sourceIndex) => {
            const value = source.values[monthIndex]?.value ?? 0;
            const height = (value / incomeMax.value) * chartHeight;

            return {
                key: `${label}-${source.name}`,
                label,
                source: source.name,
                value,
                color: source.color,
                x: startX + sourceIndex * barWidth,
                y: chartBottom - height,
                width: Math.max(barWidth - 2, 1),
                height,
            };
        });
    });
});

watch(
    () => props.filters,
    (filters) => {
        startDate.value = filters.start_date;
        endDate.value = filters.end_date;
        categoryId.value = filters.category_id?.toString() ?? '';
    },
);

function chartScale(values: number[]): number {
    const maximum = Math.max(...values, 0);
    return Math.max(1, Math.ceil(maximum / 5) * 5);
}

function gridY(value: number, maximum: number): number {
    return chartBottom - (value / maximum) * chartHeight;
}

function formatMoney(value: number): string {
    return `KSh ${new Intl.NumberFormat('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value)}`;
}

function axisMoney(value: number): string {
    return value >= 1000 ? `${(value / 1000).toFixed(value % 1000 === 0 ? 0 : 1)}k` : String(Math.round(value));
}

function setDatePreset(preset: 'month' | 'last30'): void {
    const [year, month, day] = props.today.split('-').map(Number);
    const formatDate = (date: Date) =>
        `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    const today = new Date(year, month - 1, day);

    if (preset === 'month') {
        startDate.value = `${year}-${String(month).padStart(2, '0')}-01`;
        endDate.value = formatDate(new Date(year, month, 0));
    } else {
        startDate.value = formatDate(new Date(year, month - 1, day - 29));
        endDate.value = props.today;
    }

    applyFilters();
}

function applyFilters(): void {
    router.get(
        route('finance.index'),
        {
            section: 'transactions',
            start_date: startDate.value || undefined,
            end_date: endDate.value || undefined,
            category_id: categoryId.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function exportUrl(): string {
    return route('finance.export', {
        start_date: startDate.value || undefined,
        end_date: endDate.value || undefined,
        category_id: categoryId.value || undefined,
    });
}

function requestDelete(transaction: TransactionRow): void {
    deleting.value = {
        itemName: `${transaction.type} transaction (${transaction.category}, ${transaction.date})`,
        deleteUrl: route('transactions.destroy', transaction.id),
    };
}

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›');
}

function transactionTypeClass(type: TransactionRow['type']): string {
    if (type === 'Expense') return 'bg-rose-100 text-rose-800';
    if (type === 'Sales') return 'bg-emerald-100 text-emerald-800';
    return 'bg-blue-100 text-blue-800';
}
</script>

<template>
    <Head title="Finance" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="w-full space-y-5 px-4 py-4 sm:px-6 lg:px-8">
            <header
                class="flex flex-col justify-between gap-3 rounded-xl bg-farm-primary px-4 py-4 text-white shadow-sm sm:flex-row sm:items-center sm:px-6"
            >
                <div class="flex items-center gap-3">
                    <Wallet class="h-6 w-6 shrink-0" aria-hidden="true" />
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white">Muhoko Farm Finance</p>
                        <h1 class="mt-1 text-xl font-semibold tracking-tight text-white sm:text-2xl">Finance</h1>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('reports-analytics.index')"
                        class="rounded-lg border border-white/60 px-3 py-2 text-sm font-medium text-white transition hover:bg-white/10"
                    >
                        Reports &amp; Analytics
                    </Link>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-600"
                        @click="showTransactionModal = true"
                    >
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        Add Transaction
                    </button>
                </div>
            </header>

            <nav aria-label="Finance sections" class="flex gap-5 border-b border-slate-200">
                <Link
                    v-for="tab in [
                        { key: 'overview', label: 'Overview' },
                        { key: 'transactions', label: 'Transactions' },
                    ]"
                    :key="tab.key"
                    :href="route('finance.index', { section: tab.key })"
                    class="border-b-2 px-1 pb-3 text-sm font-medium transition"
                    :class="
                        section === tab.key
                            ? 'border-farm-primary text-farm-primary'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700'
                    "
                    :aria-current="section === tab.key ? 'page' : undefined"
                >
                    {{ tab.label }}
                </Link>
            </nav>

            <template v-if="section === 'overview'">
                <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                    <header class="bg-blue-700 px-4 py-3 text-sm font-semibold text-white">Financial Snapshot ({{ monthLabel }})</header>
                    <div class="grid grid-cols-2 gap-2 p-3 sm:grid-cols-3 sm:gap-3 sm:p-4 lg:grid-cols-5">
                        <article
                            v-for="card in summaryCards"
                            :key="card.label"
                            class="flex min-h-20 flex-col items-center justify-center rounded-lg border border-blue-100 px-2 py-3 text-center"
                        >
                            <p class="text-base font-bold tabular-nums sm:text-lg" :class="card.color">{{ formatMoney(card.value) }}</p>
                            <p class="mt-1 text-[10px] font-medium uppercase tracking-wide text-slate-500">{{ card.label }}</p>
                            <p v-if="card.note" class="mt-1 text-[10px] leading-tight text-slate-400">{{ card.note }}</p>
                        </article>
                    </div>
                </section>

                <section class="grid gap-4 lg:grid-cols-2">
                    <article class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                        <header class="flex items-center gap-2 bg-farm-primary px-4 py-3 text-sm font-semibold text-white">
                            <ChartColumnIncreasing class="h-4 w-4" aria-hidden="true" />
                            Expense Breakdown (Top 5)
                        </header>
                        <div class="p-3 sm:p-4">
                            <div v-if="expenseBars.length" class="overflow-x-auto">
                                <svg
                                    viewBox="0 0 720 250"
                                    class="h-64 w-full min-w-[560px]"
                                    role="img"
                                    aria-label="Top five expense categories this month"
                                >
                                    <g v-for="tick in 5" :key="tick">
                                        <line
                                            :x1="chartLeft"
                                            :x2="chartRight"
                                            :y1="gridY(((tick - 1) * expenseMax) / 4, expenseMax)"
                                            :y2="gridY(((tick - 1) * expenseMax) / 4, expenseMax)"
                                            stroke="#94a3b8"
                                            stroke-opacity="0.35"
                                        />
                                        <text
                                            x="50"
                                            :y="gridY(((tick - 1) * expenseMax) / 4, expenseMax) + 4"
                                            text-anchor="end"
                                            class="fill-slate-500 text-[10px]"
                                        >
                                            {{ axisMoney(((tick - 1) * expenseMax) / 4) }}
                                        </text>
                                    </g>
                                    <g v-for="bar in expenseBars" :key="bar.category">
                                        <rect
                                            :x="bar.x"
                                            :y="bar.y"
                                            :width="bar.width"
                                            :height="bar.height"
                                            rx="4"
                                            fill="#ef4444"
                                            fill-opacity="0.82"
                                        />
                                        <text :x="bar.x + bar.width / 2" y="221" text-anchor="middle" class="fill-slate-600 text-[10px]">
                                            {{ bar.category.slice(0, 14) }}
                                        </text>
                                        <title>{{ bar.category }}: {{ formatMoney(bar.amount) }}</title>
                                    </g>
                                </svg>
                            </div>
                            <p v-else class="flex h-56 items-center justify-center text-sm text-slate-500">No expense transactions for this month.</p>
                        </div>
                    </article>

                    <article class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                        <header class="flex items-center gap-2 bg-farm-primary px-4 py-3 text-sm font-semibold text-white">
                            <ChartColumnIncreasing class="h-4 w-4" aria-hidden="true" />
                            Income Sources (Last 6 Months)
                        </header>
                        <div class="p-3 sm:p-4">
                            <div v-if="incomeBars.length" class="overflow-x-auto">
                                <svg
                                    viewBox="0 0 720 250"
                                    class="h-64 w-full min-w-[560px]"
                                    role="img"
                                    aria-label="Income sources by month for the last six months"
                                >
                                    <g v-for="tick in 5" :key="tick">
                                        <line
                                            :x1="chartLeft"
                                            :x2="chartRight"
                                            :y1="gridY(((tick - 1) * incomeMax) / 4, incomeMax)"
                                            :y2="gridY(((tick - 1) * incomeMax) / 4, incomeMax)"
                                            stroke="#94a3b8"
                                            stroke-opacity="0.35"
                                        />
                                        <text
                                            x="50"
                                            :y="gridY(((tick - 1) * incomeMax) / 4, incomeMax) + 4"
                                            text-anchor="end"
                                            class="fill-slate-500 text-[10px]"
                                        >
                                            {{ axisMoney(((tick - 1) * incomeMax) / 4) }}
                                        </text>
                                    </g>
                                    <g v-for="bar in incomeBars" :key="bar.key">
                                        <rect :x="bar.x" :y="bar.y" :width="bar.width" :height="bar.height" rx="2" :fill="bar.color" />
                                        <title>{{ bar.label }} · {{ bar.source }}: {{ formatMoney(bar.value) }}</title>
                                    </g>
                                    <text
                                        v-for="(month, index) in overview.incomeMonths"
                                        :key="month"
                                        :x="chartLeft + ((index + 0.5) * chartWidth) / Math.max(overview.incomeMonths.length, 1)"
                                        y="221"
                                        text-anchor="middle"
                                        class="fill-slate-600 text-[10px]"
                                    >
                                        {{ month }}
                                    </text>
                                </svg>
                            </div>
                            <p v-else class="flex h-56 items-center justify-center text-sm text-slate-500">
                                No income transactions for the last six months.
                            </p>
                            <ul v-if="overview.incomeSources.length" class="mt-2 flex flex-wrap gap-x-4 gap-y-2 border-t border-slate-100 pt-3">
                                <li
                                    v-for="source in overview.incomeSources"
                                    :key="source.name"
                                    class="flex items-center gap-1.5 text-xs text-slate-600"
                                >
                                    <span class="h-2.5 w-2.5 rounded-sm" :style="{ backgroundColor: source.color }"></span>
                                    {{ source.name }}
                                </li>
                            </ul>
                        </div>
                    </article>
                </section>
            </template>

            <template v-else>
                <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                    <header class="bg-farm-primary px-4 py-3 text-sm font-semibold text-white">
                        Transactions from {{ filters.start_date }} to {{ filters.end_date }}
                    </header>
                    <div
                        class="m-3 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:m-4 sm:grid-cols-[1fr_1fr_1.2fr_auto_auto_auto] sm:items-end"
                    >
                        <div>
                            <label for="finance-start-date" class="mb-1 block text-xs font-medium text-slate-700">Start</label>
                            <input id="finance-start-date" v-model="startDate" type="date" class="w-full rounded-md border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label for="finance-end-date" class="mb-1 block text-xs font-medium text-slate-700">End</label>
                            <input id="finance-end-date" v-model="endDate" type="date" class="w-full rounded-md border-slate-300 text-sm" />
                        </div>
                        <div>
                            <label for="finance-category" class="mb-1 block text-xs font-medium text-slate-700">Category</label>
                            <select id="finance-category" v-model="categoryId" class="w-full rounded-md border-slate-300 text-sm">
                                <option value="">All Categories</option>
                                <option v-for="category in categories" :key="category.id" :value="String(category.id)">{{ category.name }}</option>
                            </select>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 rounded-md bg-farm-primary px-4 py-2 text-sm font-medium text-white hover:bg-farm-secondary"
                            @click="applyFilters"
                        >
                            <Search class="h-4 w-4" aria-hidden="true" />
                            Filter
                        </button>
                        <button
                            type="button"
                            class="rounded-md border border-farm-primary bg-white px-3 py-2 text-sm text-farm-primary hover:bg-farm-primary hover:text-white"
                            @click="setDatePreset('month')"
                        >
                            Current Month
                        </button>
                        <button
                            type="button"
                            class="rounded-md border border-farm-primary bg-white px-3 py-2 text-sm text-farm-primary hover:bg-farm-primary hover:text-white"
                            @click="setDatePreset('last30')"
                        >
                            Last 30 Days
                        </button>
                    </div>
                    <div class="overflow-x-auto px-3 pb-3 sm:px-4 sm:pb-4">
                        <table class="min-w-[900px] divide-y divide-slate-200 text-left text-sm">
                            <thead class="bg-farm-primary text-xs text-white">
                                <tr>
                                    <th class="px-3 py-3 font-semibold">Date</th>
                                    <th class="px-3 py-3 font-semibold">Type</th>
                                    <th class="px-3 py-3 font-semibold">Category</th>
                                    <th class="px-3 py-3 font-semibold">Description</th>
                                    <th class="px-3 py-3 text-right font-semibold">Units</th>
                                    <th class="px-3 py-3 text-right font-semibold">Unit Cost</th>
                                    <th class="px-3 py-3 text-right font-semibold">Amount (KSh)</th>
                                    <th class="px-3 py-3 text-right font-semibold">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="transaction in transactions.data" :key="transaction.id" class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-3 py-3 text-slate-600">{{ transaction.date }}</td>
                                    <td class="px-3 py-3">
                                        <span class="rounded-full px-2 py-1 text-xs font-medium" :class="transactionTypeClass(transaction.type)">{{
                                            transaction.type
                                        }}</span>
                                    </td>
                                    <td class="px-3 py-3 font-medium text-slate-800">{{ transaction.category }}</td>
                                    <td class="max-w-56 truncate px-3 py-3 text-slate-600" :title="transaction.description ?? ''">
                                        {{ transaction.description || '—' }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-slate-600">{{ transaction.units ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right tabular-nums text-slate-600">
                                        {{ transaction.unitCost === null ? '—' : formatMoney(transaction.unitCost) }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-medium tabular-nums text-slate-800">
                                        {{ formatMoney(transaction.amount) }}
                                    </td>
                                    <td class="px-3 py-3 text-right">
                                        <button
                                            type="button"
                                            class="rounded-md bg-red-600 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-red-700"
                                            :aria-label="`Delete ${transaction.type} transaction from ${transaction.date}`"
                                            @click="requestDelete(transaction)"
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="transactions.data.length === 0">
                                    <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">
                                        No transactions match the selected filters.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <footer class="flex flex-col gap-3 border-t border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-slate-500">
                            Showing {{ transactions.from ?? 0 }}–{{ transactions.to ?? 0 }} of {{ transactions.total }} transactions · Page
                            {{ transactions.current_page }} of {{ transactions.last_page }}
                        </p>
                        <nav aria-label="Transaction pagination" class="flex flex-wrap justify-end gap-1">
                            <template v-for="(link, index) in transactions.links" :key="`${index}-${link.label}`">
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
            </template>

            <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                <header class="flex items-center gap-2 bg-farm-primary px-4 py-3 text-sm font-semibold text-white">
                    <FileSpreadsheet class="h-4 w-4" aria-hidden="true" />
                    Export Report
                </header>
                <div class="grid gap-3 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    <div>
                        <label for="finance-export-start" class="mb-1 block text-xs font-medium text-slate-700">Start Date</label>
                        <input id="finance-export-start" v-model="startDate" type="date" class="w-full rounded-md border-slate-300 text-sm" />
                    </div>
                    <div>
                        <label for="finance-export-end" class="mb-1 block text-xs font-medium text-slate-700">End Date</label>
                        <input id="finance-export-end" v-model="endDate" type="date" class="w-full rounded-md border-slate-300 text-sm" />
                    </div>
                    <a
                        :href="exportUrl()"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-600"
                    >
                        <Download class="h-4 w-4" aria-hidden="true" />
                        Download Excel-compatible CSV
                    </a>
                    <p class="text-xs text-slate-500 sm:col-span-3">
                        The report includes a carried-forward balance and signed transaction amounts. Your category filter only changes which transactions are shown.
                    </p>
                </div>
            </section>

            <TransactionFormModal :show="showTransactionModal" :today="today" :categories="categories" @close="showTransactionModal = false" />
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