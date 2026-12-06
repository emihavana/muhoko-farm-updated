<script setup lang="ts">
import ConfirmDeleteModal from '@/components/Modals/ConfirmDeleteModal.vue';
import CowFormModal from '@/components/Modals/CowFormModal.vue';
import EndLactationModal from '@/components/Modals/EndLactationModal.vue';
import ImageLightbox from '@/components/Modals/ImageLightbox.vue';
import SireDetailsModal from '@/components/Modals/SireDetailsModal.vue';
import StartLactationModal from '@/components/Modals/StartLactationModal.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Maximize2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface AnimalLink {
    id: number;
    tag: string;
    name: string | null;
}

interface SireLink {
    id: number;
    name: string;
    bullCode: string | null;
    breed: string | null;
    notes: string | null;
}

interface AnimalFormValues {
    id: number;
    tag: string;
    name: string | null;
    breed: string | null;
    dob: string | null;
    status: string;
    expected_calving_date: string | null;
    lactation_number: number;
    dam_id: number | null;
    sire_id: number | null;
}

interface LactationSummary {
    number: number;
    totalProduction: number;
    daysRecorded: number;
    averageDailyProduction: number;
}

interface DeleteIntent {
    itemName: string;
    deleteUrl: string;
}

interface AnimalDetails extends AnimalLink {
    breed: string | null;
    status: string;
    dob: string | null;
    expectedCalvingDate: string | null;
    age: string;
    lactationNumber: number;
    dam: AnimalLink | null;
    sire: SireLink | null;
}

interface AnimalPicture {
    id: number;
    name: string;
    url: string | null;
    isPrimary: boolean;
}

interface LactationRow {
    id: number | string;
    number: number;
    startDate: string | null;
    endDate: string | null;
    totalProduction: number;
    daysRecorded: number;
    averageDailyProduction: number;
    inProgress: boolean;
}

interface HealthRecordRow {
    id: number;
    visitDate: string;
    vet: string;
    reason: string;
    notes: string | null;
}

interface OffspringRow extends AnimalLink {
    status: string;
    dob: string | null;
}

interface MilkProductionRow {
    date: string;
    litres: number;
}

const props = defineProps<{
    animal: AnimalDetails;
    animalForm: AnimalFormValues;
    statuses: string[];
    parentOptions: {
        dams: { id: number; tag: string; name: string | null }[];
        sires: { id: number; name: string; bull_code: string | null }[];
    };
    today: string;
    currentLactation: LactationSummary;
    pictures: AnimalPicture[];
    lactations: LactationRow[];
    activeLactationExists: boolean;
    canStartLactation: boolean;
    healthHistory: HealthRecordRow[];
    offspring: OffspringRow[];
    milkProduction: MilkProductionRow[];        // full lactation, ascending — graph
    milkProductionRecent: MilkProductionRow[];  // last 30 days, descending — bottom list
    lactationStart: string;
    lactationDay: number;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Herd', href: '/animals' },
    { title: props.animal.tag, href: `/animals/${props.animal.id}` },
];

const uploadForm = useForm<{ picture: File | null }>({ picture: null });
const uploadInput = ref<HTMLInputElement | null>(null);
const showCowModal = ref(false);
const showSireDetails = ref(false);
const showStartLactation = ref(false);
const showEndLactation = ref(false);
const lightboxPicture = ref<AnimalPicture | null>(null);
const deleting = ref<DeleteIntent | null>(null);
const isCompressing = ref(false);
const compressionError = ref('');
const compressionInfo = ref('');
const compressionChangePercent = ref<number | null>(null);
const hasLactationDetails = computed(() => !['Calf', 'Heifer', 'Sold'].includes(props.animal.status));
const pictureCountLabel = computed(() => `${props.pictures.length} / 5 pictures`);
const compressionBadge = computed(() => {
    if (compressionChangePercent.value === null) return null;

    const change = compressionChangePercent.value;
    const sizeChange = change >= 0 ? `${change}% smaller` : `${Math.abs(change)}% larger`;

    if (change >= 70) return { label: `Excellent · ${sizeChange}`, class: 'bg-farm-success text-white' };
    if (change >= 40) return { label: `Good · ${sizeChange}`, class: 'bg-farm-warning text-farm-dark' };

    return { label: `Moderate · ${sizeChange}`, class: 'bg-farm-orange text-white' };
});

function formatLitres(value: number): string {
    return new Intl.NumberFormat('en', { maximumFractionDigits: 2 }).format(value);
}

function formatBytes(bytes: number): string {
    return bytes >= 1024 * 1024 ? `${(bytes / (1024 * 1024)).toFixed(2)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

function statusClass(status: string): string {
    if (status === 'Lactating') return 'bg-farm-success text-white';
    if (status === 'Dry' || status === 'Pregnant') return 'bg-farm-warning text-farm-dark';
    if (status === 'Sold') return 'bg-farm-danger text-white';
    return 'bg-farm-info text-farm-dark';
}

// ---------- Full-lactation daily line chart ----------
const hoveredIndex = ref<number | null>(null);

const productionChart = computed(() => {
    const data = props.milkProduction;
    if (data.length === 0) return null;

    const width = 900;
    const height = 340;
    const padding = { top: 24, right: 20, bottom: 48, left: 52 };
    const innerW = width - padding.left - padding.right;
    const innerH = height - padding.top - padding.bottom;

    const values = data.map((d) => d.litres);
    const maxRaw = Math.max(...values, 0);
    const minRaw = Math.min(...values, maxRaw);

    const niceMax = maxRaw <= 0 ? 1 : Math.ceil(maxRaw * 1.15);
    const niceMin = Math.max(0, Math.floor(minRaw * 0.85));

    const xStep = data.length > 1 ? innerW / (data.length - 1) : 0;
    const yFor = (v: number) =>
        padding.top + innerH - ((v - niceMin) / (niceMax - niceMin || 1)) * innerH;
    const xFor = (i: number) => padding.left + i * xStep;

    const points = data.map((d, i) => ({
        date: d.date,
        label: d.date.split(',').slice(0, 1).join('').trim(),
        litres: d.litres,
        x: xFor(i),
        y: yFor(d.litres),
    }));

    const linePath = points
        .map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x.toFixed(2)} ${p.y.toFixed(2)}`)
        .join(' ');

    const areaPath =
        points.length > 0
            ? `${linePath} L ${points[points.length - 1].x.toFixed(2)} ${(padding.top + innerH).toFixed(2)} L ${points[0].x.toFixed(2)} ${(padding.top + innerH).toFixed(2)} Z`
            : '';

    const tickCount = 5;
    const ticks = Array.from({ length: tickCount + 1 }, (_, i) => {
        const value = niceMin + ((niceMax - niceMin) * i) / tickCount;
        return { value, y: yFor(value) };
    });

    const threshold = maxRaw * 0.04 || 0.2;
    const peaks: typeof points = [];
    const dips: typeof points = [];

    for (let i = 1; i < points.length - 1; i++) {
        const prev = points[i - 1];
        const curr = points[i];
        const next = points[i + 1];
        if (curr.litres >= prev.litres && curr.litres >= next.litres && curr.litres - Math.min(prev.litres, next.litres) >= threshold) {
            peaks.push(curr);
        } else if (curr.litres <= prev.litres && curr.litres <= next.litres && Math.max(prev.litres, next.litres) - curr.litres >= threshold) {
            dips.push(curr);
        }
    }

    const labelEvery = Math.max(1, Math.ceil(data.length / 8));
    const xTicks = points.filter((_, i) => i % labelEvery === 0 || i === points.length - 1);

    const total = values.reduce((a, b) => a + b, 0);
    const avg = total / values.length;
    const peakPoint = points.reduce((a, b) => (b.litres > a.litres ? b : a), points[0]);
    const lowPoint = points.reduce((a, b) => (b.litres < a.litres ? b : a), points[0]);

    return {
        width, height, padding, innerW, innerH,
        min: niceMin, max: niceMax,
        points, linePath, areaPath, ticks, xTicks, peaks, dips,
        total, avg, avgY: yFor(avg),
        peakPoint, lowPoint,
        xStep,
    };
});

const hoveredPoint = computed(() => {
    if (!productionChart.value || hoveredIndex.value === null) return null;
    return productionChart.value.points[hoveredIndex.value] ?? null;
});

const tooltip = computed(() => {
    if (!productionChart.value || !hoveredPoint.value) return null;
    const p = hoveredPoint.value;
    const chartW = productionChart.value.width;
    const boxW = 140;
    const boxH = 46;
    let left = p.x + 12;
    if (left + boxW > chartW - productionChart.value.padding.right) {
        left = p.x - boxW - 12;
    }
    const top = Math.max(4, p.y - boxH - 12);
    return { left, top, boxW, boxH, point: p };
});

function handleChartMove(event: MouseEvent): void {
    const chart = productionChart.value;
    if (!chart) return;
    const target = event.currentTarget as SVGSVGElement;
    const rect = target.getBoundingClientRect();
    const scaleX = chart.width / rect.width;
    const svgX = (event.clientX - rect.left) * scaleX;
    const rel = (svgX - chart.padding.left) / (chart.xStep || 1);
    hoveredIndex.value = Math.max(0, Math.min(chart.points.length - 1, Math.round(rel)));
}

function handleChartLeave(): void {
    hoveredIndex.value = null;
}

// ---------- /Chart ----------

async function selectPicture(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;

    uploadForm.picture = null;
    compressionError.value = '';
    compressionInfo.value = '';
    compressionChangePercent.value = null;
    isCompressing.value = true;

    try {
        const bitmap = await createImageBitmap(file);
        try {
            const maxDimension = 1600;
            const scale = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(bitmap.width * scale);
            canvas.height = Math.round(bitmap.height * scale);

            const context = canvas.getContext('2d');
            if (!context) throw new Error('Image compression is unavailable in this browser.');

            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            let imageType = 'image/webp';
            let extension = 'webp';
            let blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, imageType, 0.82));
            if (!blob || blob.type !== imageType) {
                imageType = 'image/jpeg';
                extension = 'jpg';
                blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, imageType, 0.85));
            }
            if (!blob || blob.type !== imageType) {
                throw new Error('This browser could not create a compressed image.');
            }
            if (blob.size > 5 * 1024 * 1024) {
                throw new Error('The compressed image is still larger than the 5 MB upload limit.');
            }

            const filename = file.name.replace(/\.[^.]+$/, '') || 'animal-picture';
            uploadForm.picture = new File([blob], `${filename}.${extension}`, { type: blob.type });
            compressionChangePercent.value = file.size > 0 ? Math.round(((file.size - blob.size) / file.size) * 100) : 0;
            compressionInfo.value = `Compressed from ${formatBytes(file.size)} to ${formatBytes(blob.size)}; maximum dimension ${maxDimension}px.`;
        } finally {
            bitmap.close();
        }
    } catch (error) {
        compressionError.value = error instanceof Error ? error.message : 'The image could not be compressed.';
    } finally {
        isCompressing.value = false;
    }
}

function uploadPicture(): void {
    uploadForm.post(route('animals.pictures.store', props.animal.id), {
        preserveScroll: true,
        onSuccess: () => {
            uploadForm.reset();
            compressionInfo.value = '';
            if (uploadInput.value) uploadInput.value.value = '';
        },
    });
}

function setPrimary(picture: AnimalPicture): void {
    router.patch(route('animals.pictures.primary', [props.animal.id, picture.id]), {}, { preserveScroll: true });
}

function deletePicture(picture: AnimalPicture): void {
    deleting.value = {
        itemName: `picture "${picture.name}"`,
        deleteUrl: route('animals.pictures.destroy', [props.animal.id, picture.id]),
    };
}

function startLactation(): void {
    showStartLactation.value = true;
}

function endLactation(): void {
    showEndLactation.value = true;
}

function printProfile(): void {
    window.print();
}
</script>

<template>
    <Head :title="`${animal.name || animal.tag} - Cow Profile`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main id="animal-profile-print" class="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">
            <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.16em] text-farm-primary">Cow profile</p>
                    <h1 class="mt-1 text-3xl font-semibold tracking-tight text-farm-primary">{{ animal.name || animal.tag }}</h1>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                        <span>Tag {{ animal.tag }}</span>
                        <span class="text-slate-300">·</span>
                        <span :class="['rounded-full px-2.5 py-1 text-xs font-semibold', statusClass(animal.status)]">{{ animal.status }}</span>
                        <span class="text-slate-300">·</span>
                        <span>Age {{ animal.age }}</span>
                        <template v-if="hasLactationDetails">
                            <span class="text-slate-300">·</span>
                            <span>Lactation #{{ animal.lactationNumber }}</span>
                        </template>
                    </div>
                </div>
                <div class="animal-profile-print-hidden flex flex-wrap gap-2">
                    <Link
                        :href="route('animals.index')"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Back
                    </Link>
                    <button
                        type="button"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        @click="printProfile"
                    >
                        PDF
                    </button>
                    <button
                        type="button"
                        class="rounded-xl bg-farm-warning px-4 py-2.5 text-sm font-semibold text-farm-dark hover:brightness-95"
                        @click="showCowModal = true"
                    >
                        Edit
                    </button>
                </div>
            </header>

            <!-- ============ FULL LACTATION GRAPH ============ -->
            <section v-if="animal.status === 'Lactating'" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="-mx-5 -mt-5 mb-4 flex flex-col justify-between gap-3 rounded-t-xl bg-farm-info px-5 py-3 sm:-mx-6 sm:-mt-6 sm:flex-row sm:items-center sm:px-6">
                    <div>
                        <h2 class="text-lg font-semibold text-farm-dark">Lactation Production Curve</h2>
                        <p class="mt-1 text-sm text-farm-dark">
                            Started {{ lactationStart }} · Day {{ lactationDay }} · {{ milkProduction.length }} day{{ milkProduction.length === 1 ? '' : 's' }} recorded
                        </p>
                    </div>
                    <span class="animal-profile-print-hidden rounded-lg border border-white/60 bg-white/10 px-3 py-1.5 text-xs font-medium text-farm-dark">
                        Lactation #{{ currentLactation.number }}
                    </span>
                </div>

                <!-- Stat cards -->
                <div v-if="productionChart" class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total</p>
                        <p class="mt-1 text-lg font-semibold text-slate-900">{{ formatLitres(productionChart.total) }} <span class="text-sm font-normal text-slate-500">L</span></p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Avg / day</p>
                        <p class="mt-1 text-lg font-semibold text-slate-900">{{ formatLitres(productionChart.avg) }} <span class="text-sm font-normal text-slate-500">L</span></p>
                    </div>
                    <div class="rounded-xl border border-farm-success/40 bg-farm-success/10 px-3 py-2">
                        <p class="text-xs font-medium uppercase tracking-wide text-farm-success">Peak</p>
                        <p class="mt-1 text-lg font-semibold text-farm-success">{{ formatLitres(productionChart.peakPoint.litres) }} <span class="text-sm font-normal">L</span></p>
                        <p class="text-[11px] text-farm-success/80">{{ productionChart.peakPoint.label }}</p>
                    </div>
                    <div class="rounded-xl border border-farm-danger/40 bg-farm-danger/10 px-3 py-2">
                        <p class="text-xs font-medium uppercase tracking-wide text-farm-danger">Lowest</p>
                        <p class="mt-1 text-lg font-semibold text-farm-danger">{{ formatLitres(productionChart.lowPoint.litres) }} <span class="text-sm font-normal">L</span></p>
                        <p class="text-[11px] text-farm-danger/80">{{ productionChart.lowPoint.label }}</p>
                    </div>
                </div>

                <!-- Chart -->
                <div v-if="productionChart" class="animal-profile-print-hidden relative w-full overflow-x-auto">
                    <svg
                        :viewBox="`0 0 ${productionChart.width} ${productionChart.height}`"
                        class="h-64 w-full min-w-[640px] sm:h-80"
                        role="img"
                        aria-label="Daily milk production for current lactation"
                        @mousemove="handleChartMove"
                        @mouseleave="handleChartLeave"
                    >
                        <defs>
                            <linearGradient id="lactation-area" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#198754" stop-opacity="0.30" />
                                <stop offset="100%" stop-color="#198754" stop-opacity="0.01" />
                            </linearGradient>
                        </defs>

                        <!-- Y grid + labels -->
                        <g>
                            <template v-for="(tick, ti) in productionChart.ticks" :key="`g-${ti}`">
                                <line
                                    :x1="productionChart.padding.left"
                                    :x2="productionChart.width - productionChart.padding.right"
                                    :y1="tick.y"
                                    :y2="tick.y"
                                    stroke="#e2e8f0"
                                    stroke-width="1"
                                />
                                <text
                                    :x="productionChart.padding.left - 8"
                                    :y="tick.y + 4"
                                    text-anchor="end"
                                    font-size="11"
                                    fill="#64748b"
                                >{{ Math.round(tick.value) }}</text>
                            </template>
                        </g>

                        <!-- X labels -->
                        <g>
                            <text
                                v-for="(p, pi) in productionChart.xTicks"
                                :key="`x-${pi}`"
                                :x="p.x"
                                :y="productionChart.height - productionChart.padding.bottom + 20"
                                text-anchor="middle"
                                font-size="11"
                                fill="#64748b"
                            >{{ p.label }}</text>
                        </g>

                        <!-- Average line -->
                        <line
                            :x1="productionChart.padding.left"
                            :x2="productionChart.width - productionChart.padding.right"
                            :y1="productionChart.avgY"
                            :y2="productionChart.avgY"
                            stroke="#94a3b8"
                            stroke-width="1"
                            stroke-dasharray="6 4"
                        />
                        <text
                            :x="productionChart.width - productionChart.padding.right - 4"
                            :y="productionChart.avgY - 6"
                            text-anchor="end"
                            font-size="10"
                            fill="#94a3b8"
                        >avg</text>

                        <!-- Area + line -->
                        <path :d="productionChart.areaPath" fill="url(#lactation-area)" />
                        <path
                            :d="productionChart.linePath"
                            fill="none"
                            stroke="#198754"
                            stroke-width="2.5"
                            stroke-linejoin="round"
                            stroke-linecap="round"
                        />

                        <!-- Data points -->
                        <circle
                            v-for="(p, i) in productionChart.points"
                            :key="`pt-${i}`"
                            :cx="p.x"
                            :cy="p.y"
                            r="2.2"
                            fill="#198754"
                        />

                        <!-- Peaks -->
                        <g v-for="(p, i) in productionChart.peaks" :key="`peak-${i}`">
                            <circle :cx="p.x" :cy="p.y" r="5" fill="#16a34a" stroke="#fff" stroke-width="1.5">
                                <title>Peak: {{ formatLitres(p.litres) }} L on {{ p.date }}</title>
                            </circle>
                        </g>

                        <!-- Dips -->
                        <g v-for="(p, i) in productionChart.dips" :key="`dip-${i}`">
                            <circle :cx="p.x" :cy="p.y" r="5" fill="#dc2626" stroke="#fff" stroke-width="1.5">
                                <title>Dip: {{ formatLitres(p.litres) }} L on {{ p.date }}</title>
                            </circle>
                        </g>

                        <!-- Hover -->
                        <template v-if="tooltip">
                            <line
                                :x1="tooltip.point.x"
                                :x2="tooltip.point.x"
                                :y1="productionChart.padding.top"
                                :y2="productionChart.padding.top + productionChart.innerH"
                                stroke="#0f172a"
                                stroke-opacity="0.25"
                                stroke-width="1"
                                stroke-dasharray="3 3"
                            />
                            <circle :cx="tooltip.point.x" :cy="tooltip.point.y" r="6" fill="#0f172a" fill-opacity="0.08" />
                            <circle :cx="tooltip.point.x" :cy="tooltip.point.y" r="4" fill="#0f172a" />
                            <g>
                                <rect
                                    :x="tooltip.left"
                                    :y="tooltip.top"
                                    :width="tooltip.boxW"
                                    :height="tooltip.boxH"
                                    rx="6"
                                    fill="#0f172a"
                                    fill-opacity="0.92"
                                />
                                <text :x="tooltip.left + 10" :y="tooltip.top + 18" font-size="11" fill="#cbd5e1">
                                    {{ tooltip.point.date }}
                                </text>
                                <text :x="tooltip.left + 10" :y="tooltip.top + 36" font-size="14" font-weight="600" fill="#ffffff">
                                    {{ formatLitres(tooltip.point.litres) }} L
                                </text>
                            </g>
                        </template>
                    </svg>

                    <div class="mt-2 flex flex-wrap items-center gap-4 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-green-700"></span> Daily litres</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-green-600"></span> Peak</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-red-600"></span> Dip</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-px w-5 border-t border-dashed border-slate-400"></span> Average</span>
                    </div>
                </div>

                <p v-else class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                    No production records since this lactation started.
                </p>
            </section>
            <!-- ============ /FULL LACTATION GRAPH ============ -->

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div
                    class="-mx-5 -mt-5 mb-4 flex items-center justify-between gap-3 rounded-t-xl bg-farm-secondary px-5 py-3 sm:-mx-6 sm:-mt-6 sm:px-6"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-white">Picture Gallery</h2>
                        <p class="mt-1 text-sm text-white">The primary picture is shown first in the gallery.</p>
                    </div>
                    <span class="text-sm font-medium text-white">{{ pictureCountLabel }}</span>
                </div>

                <div v-if="pictures.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    <figure v-for="picture in pictures" :key="picture.id" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <button type="button" class="relative block w-full" :aria-label="`View ${picture.name}`" @click="lightboxPicture = picture">
                            <img v-if="picture.url" :src="picture.url" :alt="picture.name" class="aspect-square w-full object-cover" />
                            <span v-else class="flex aspect-square items-center justify-center px-4 text-center text-sm text-slate-500">
                                Image unavailable
                            </span>
                            <span class="absolute bottom-2 right-2 rounded-md bg-farm-dark/80 p-1.5 text-white">
                                <Maximize2 class="h-4 w-4" aria-hidden="true" />
                            </span>
                        </button>
                        <figcaption class="space-y-2 p-3">
                            <div class="flex min-h-5 items-center justify-between gap-2">
                                <span class="truncate text-xs font-medium text-slate-700">{{ picture.name }}</span>
                                <span
                                    v-if="picture.isPrimary"
                                    class="shrink-0 rounded-full bg-farm-success px-2 py-0.5 text-[10px] font-semibold text-white"
                                >
                                    Primary
                                </span>
                            </div>
                            <div class="animal-profile-print-hidden flex flex-wrap gap-2 text-xs">
                                <button
                                    v-if="!picture.isPrimary"
                                    type="button"
                                    class="font-medium text-farm-primary hover:underline"
                                    @click="setPrimary(picture)"
                                >
                                    Set primary
                                </button>
                                <button type="button" class="font-medium text-farm-danger hover:underline" @click="deletePicture(picture)">
                                    Delete
                                </button>
                            </div>
                        </figcaption>
                    </figure>
                </div>
                <div v-else class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">
                    No pictures have been uploaded.
                </div>

                <form
                    v-if="pictures.length < 5"
                    class="animal-profile-print-hidden mt-5 border-t border-slate-100 pt-5"
                    @submit.prevent="uploadPicture"
                >
                    <label for="animal-picture" class="block text-sm font-medium text-slate-700">Upload a picture</label>
                    <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <input
                            id="animal-picture"
                            ref="uploadInput"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-farm-success file:px-3 file:py-2 file:font-medium file:text-white"
                            @change="selectPicture"
                        />
                        <button
                            type="submit"
                            :disabled="!uploadForm.picture || uploadForm.processing || isCompressing"
                            class="shrink-0 rounded-xl bg-farm-success px-4 py-2.5 text-sm font-semibold text-white hover:brightness-90 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {{ isCompressing ? 'Compressing...' : uploadForm.processing ? 'Uploading...' : 'Upload picture' }}
                        </button>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">
                        Images are resized to at most 1600px and compressed as WebP (or JPEG fallback). Upload limit: 5 MB.
                    </p>
                    <div v-if="compressionInfo" class="mt-2 flex flex-wrap items-center gap-2">
                        <span v-if="compressionBadge" :class="['rounded-full px-2.5 py-1 text-xs font-semibold', compressionBadge.class]">
                            {{ compressionBadge.label }}
                        </span>
                        <p class="text-xs font-medium text-slate-600">{{ compressionInfo }}</p>
                    </div>
                    <p v-if="compressionError" class="mt-1 text-sm text-rose-600">{{ compressionError }}</p>
                    <p v-if="uploadForm.errors.picture" class="mt-1 text-sm text-rose-600">{{ uploadForm.errors.picture }}</p>
                </form>
                <p v-else class="animal-profile-print-hidden mt-5 border-t border-slate-100 pt-4 text-sm text-slate-500">
                    The gallery limit of five pictures has been reached.
                </p>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="-mx-5 -mt-5 mb-4 rounded-t-xl bg-farm-primary px-5 py-3 text-lg font-semibold text-white sm:-mx-6 sm:-mt-6 sm:px-6">
                    Basic Information
                </h2>
                <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-slate-200 bg-slate-200 lg:grid-cols-4">
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Tag</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ animal.tag }}</dd>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Name</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ animal.name || '—' }}</dd>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Breed</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ animal.breed || '—' }}</dd>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Date of birth</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ animal.dob || '—' }}</dd>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Age</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ animal.age }}</dd>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ animal.status }}</dd>
                    </div>
                    <div v-if="hasLactationDetails" class="bg-white px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Lactation number</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ animal.lactationNumber }}</dd>
                    </div>
                    <div v-if="hasLactationDetails" class="bg-white px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Expected calving date</dt>
                        <dd class="mt-1 font-medium text-slate-900">{{ animal.expectedCalvingDate || '—' }}</dd>
                    </div>
                    <div class="bg-white px-4 py-3">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Dam</dt>
                        <dd class="mt-1 font-medium text-slate-900">
                            <Link v-if="animal.dam" :href="route('animals.show', animal.dam.id)" class="text-farm-primary hover:underline">
                                {{ animal.dam.name || animal.dam.tag }} ({{ animal.dam.tag }})
                            </Link>
                            <span v-else>—</span>
                        </dd>
                    </div>
                    <div class="bg-white px-4 py-3 sm:col-span-2 lg:col-span-4">
                        <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Sire</dt>
                        <dd class="mt-1 font-medium text-slate-900">
                            <button v-if="animal.sire" type="button" class="text-farm-primary hover:underline" @click="showSireDetails = true">
                                {{ animal.sire.name }} ({{ animal.sire.bullCode || `Sire #${animal.sire.id}` }})
                            </button>
                            <span v-else>—</span>
                        </dd>
                    </div>
                </dl>
            </section>

            <section v-if="hasLactationDetails" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div
                    class="-mx-5 -mt-5 mb-4 flex flex-col justify-between gap-3 rounded-t-xl bg-farm-info px-5 py-3 sm:-mx-6 sm:-mt-6 sm:flex-row sm:items-center sm:px-6"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-farm-dark">Lactation Management</h2>
                        <p class="mt-1 text-sm text-farm-dark">
                            Current status:
                            <span class="font-medium text-farm-dark">{{ animal.status }}</span>
                            <span v-if="activeLactationExists && animal.status !== 'Lactating'" class="ml-1 font-medium">(open history record)</span>
                        </p>
                    </div>
                    <div class="animal-profile-print-hidden flex flex-wrap gap-2">
                        <button
                            v-if="canStartLactation"
                            type="button"
                            class="rounded-xl bg-farm-warning px-4 py-2.5 text-sm font-semibold text-farm-dark hover:brightness-95"
                            @click="startLactation"
                        >
                            Start New Lactation
                        </button>
                        <button
                            v-else-if="animal.status === 'Lactating'"
                            type="button"
                            class="rounded-xl bg-farm-warning px-4 py-2.5 text-sm font-semibold text-farm-dark hover:brightness-95"
                            @click="endLactation"
                        >
                            End Current Lactation
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="farm-table min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Lactation #</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Total production</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Days recorded</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Average daily</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Period</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="lactation in lactations" :key="lactation.id" :class="lactation.inProgress ? 'bg-farm-info/20' : ''">
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-900">
                                    #{{ lactation.number }}
                                    <span v-if="lactation.inProgress" class="text-slate-500">(Current)</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ formatLitres(lactation.totalProduction) }} L</td>
                                <td class="px-4 py-3 text-slate-600">{{ lactation.daysRecorded }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ formatLitres(lactation.averageDailyProduction) }} L</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                    <span
                                        v-if="lactation.inProgress"
                                        class="rounded-full bg-farm-success px-2.5 py-1 text-xs font-semibold text-white"
                                    >
                                        In Progress
                                    </span>
                                    <span v-else>
                                        {{ lactation.startDate || '—' }}
                                        <template v-if="lactation.endDate"> – {{ lactation.endDate }}</template>
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="lactations.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">No lactation history recorded.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div
                    class="-mx-5 -mt-5 mb-4 flex items-center justify-between gap-3 rounded-t-xl bg-farm-warning px-5 py-3 sm:-mx-6 sm:-mt-6 sm:px-6"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-farm-dark">Health History</h2>
                        <p class="mt-1 text-sm text-farm-dark">Latest veterinary and breeding records.</p>
                    </div>
                    <Link
                        :href="route('health-breeding.index')"
                        class="animal-profile-print-hidden text-sm font-medium text-farm-dark hover:underline"
                    >
                        All records
                    </Link>
                </div>
                <div v-if="healthHistory.length" class="space-y-3">
                    <article v-for="record in healthHistory" :key="record.id" class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-full bg-farm-warning px-2.5 py-1 text-xs font-semibold text-farm-dark">{{ record.reason }}</span>
                            <time class="text-xs text-slate-500">{{ record.visitDate }}</time>
                        </div>
                        <p class="mt-2 text-sm font-medium text-slate-800">{{ record.vet }}</p>
                        <p v-if="record.notes" class="mt-1 whitespace-pre-wrap text-sm text-slate-600">{{ record.notes }}</p>
                    </article>
                </div>
                <p v-else class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                    No health or breeding records for this animal.
                </p>
            </section>

            <section v-if="offspring.length" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <h2 class="-mx-5 -mt-5 mb-4 rounded-t-xl bg-farm-success px-5 py-3 text-lg font-semibold text-white sm:-mx-6 sm:-mt-6 sm:px-6">
                    Calves &amp; Offspring
                </h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <Link
                        v-for="child in offspring"
                        :key="child.id"
                        :href="route('animals.show', child.id)"
                        class="rounded-xl border border-slate-200 p-4 transition hover:border-farm-success hover:bg-farm-success/10"
                    >
                        <p class="font-semibold text-slate-900">{{ child.name || child.tag }}</p>
                        <p class="mt-1 text-sm text-slate-500">Tag {{ child.tag }} · {{ child.status }}</p>
                        <p class="mt-1 text-xs text-slate-500">Born {{ child.dob || '—' }}</p>
                    </Link>
                </div>
            </section>

            <!-- ============ RECENT MILK PRODUCTION (LAST 30 DAYS) ============ -->
            <section v-if="animal.status === 'Lactating'" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="-mx-5 -mt-5 mb-4 rounded-t-xl bg-farm-dark px-5 py-3 sm:-mx-6 sm:-mt-6 sm:px-6">
                    <h2 class="text-lg font-semibold text-white">Recent Milk Production</h2>
                    <p class="mt-1 text-sm text-slate-200">Daily totals for the last 30 days (newest first).</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="farm-table min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Date</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Production</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="day in milkProductionRecent" :key="day.date">
                                <td class="px-4 py-3 text-slate-600">{{ day.date }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ formatLitres(day.litres) }} L</td>
                            </tr>
                            <tr v-if="milkProductionRecent.length === 0">
                                <td colspan="2" class="px-4 py-8 text-center text-sm text-slate-500">No production records in the last 30 days.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <!-- ============ /RECENT MILK PRODUCTION ============ -->

            <CowFormModal
                :show="showCowModal"
                :cow="animalForm"
                :statuses="statuses"
                :dams="parentOptions.dams"
                :sires="parentOptions.sires"
                @close="showCowModal = false"
            />
            <StartLactationModal
                :show="showStartLactation"
                :cow="{ id: animal.id, tag: animal.tag, name: animal.name, lactationNumber: animal.lactationNumber }"
                :today="today"
                @close="showStartLactation = false"
            />
            <EndLactationModal
                :show="showEndLactation"
                :cow="{ id: animal.id, tag: animal.tag, name: animal.name }"
                :summary="currentLactation"
                :today="today"
                @close="showEndLactation = false"
            />
            <SireDetailsModal :show="showSireDetails" :sire="animal.sire" @close="showSireDetails = false" />
            <ImageLightbox
                :show="lightboxPicture !== null"
                :name="lightboxPicture?.name ?? ''"
                :url="lightboxPicture?.url ?? null"
                @close="lightboxPicture = null"
            />
            <ConfirmDeleteModal
                :show="deleting !== null"
                :item-name="deleting?.itemName ?? ''"
                :delete-url="deleting?.deleteUrl ?? ''"
                @close="deleting = null"
            />
        </main>
    </AppLayout>
</template>

<style>
@page {
    margin: 12mm;
}

@media print {
    body * {
        visibility: hidden !important;
    }

    #animal-profile-print,
    #animal-profile-print * {
        visibility: visible !important;
    }

    #animal-profile-print {
        position: absolute;
        inset: 0;
        width: 100%;
        max-width: none;
        padding: 0 !important;
    }

    .animal-profile-print-hidden {
        display: none !important;
    }
}
</style>