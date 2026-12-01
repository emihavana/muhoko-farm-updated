<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import ConfirmDeleteModal from '@/components/Modals/ConfirmDeleteModal.vue';
import HealthRecordModal from '@/components/Modals/HealthRecordModal.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface HealthRecordRow {
    id: number;
    visitDate: string;
    vet: string;
    reason: string;
    cow: string;
    tag: string | null;
    notes: string | null;
    recorded: string | null;
}

interface RecordPaginator {
    data: HealthRecordRow[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
}

const props = defineProps<{
    records: RecordPaginator;
    today: string;
    animals: { id: number; tag: string; name: string | null }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Health & Breeding', href: '/health-breeding' }];
const showRecordModal = ref(false);
const deleting = ref<{ itemName: string; deleteUrl: string } | null>(null);

function deleteRecord(record: HealthRecordRow): void {
    deleting.value = {
        itemName: `${record.reason} record for ${record.cow}`,
        deleteUrl: route('health-records.destroy', record.id),
    };
}

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›');
}
</script>

<template>
    <Head title="Health & Breeding" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="w-full space-y-5 px-4 py-4 sm:px-6 lg:px-8">
            <header class="flex flex-col justify-between gap-3 rounded-lg bg-farm-primary px-4 py-3 text-white shadow-sm sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white">Herd management</p>
                    <h1 class="mt-1 text-2xl font-semibold tracking-tight text-white">Health &amp; Breeding</h1>
                    <p class="mt-1 text-sm text-white">Keep track of veterinary visits and breeding events.</p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl bg-farm-success px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:brightness-90"
                    @click="showRecordModal = true"
                >
                    Add Record
                </button>
            </header>

            <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="text-base font-semibold text-farm-primary">Health and breeding records</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Showing {{ records.from ?? 0 }}–{{ records.to ?? 0 }} of {{ records.total }} records
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="farm-table min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                            <tr>
                                <th scope="col" class="whitespace-nowrap px-2 py-3.5 font-semibold sm:px-5">Visit Date</th>
                                <th scope="col" class="px-2 py-3.5 font-semibold sm:px-5">Vet</th>
                                <th scope="col" class="px-2 py-3.5 font-semibold sm:px-5">Reason</th>
                                <th scope="col" class="px-2 py-3.5 font-semibold sm:px-5">Cow</th>
                                <th scope="col" class="hidden min-w-48 px-5 py-3.5 font-semibold md:table-cell">Notes</th>
                                <th scope="col" class="hidden whitespace-nowrap px-5 py-3.5 font-semibold sm:table-cell">Recorded</th>
                                <th scope="col" class="px-2 py-3.5 text-right font-semibold sm:px-5">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="record in records.data" :key="record.id" class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-2 py-4 text-slate-600 sm:px-5">{{ record.visitDate }}</td>
                                <td class="whitespace-nowrap px-2 py-4 font-medium text-slate-900 sm:px-5">{{ record.vet }}</td>
                                <td class="whitespace-nowrap px-2 py-4 sm:px-5">
                                    <span class="inline-flex rounded-full bg-farm-warning px-2.5 py-1 text-xs font-medium text-farm-dark">
                                        {{ record.reason }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-2 py-4 font-medium text-slate-900 sm:px-5">
                                    {{ record.cow }}
                                    <span v-if="record.tag" class="mt-0.5 block text-xs font-normal text-slate-500">{{ record.tag }}</span>
                                </td>
                                <td class="hidden min-w-48 px-5 py-4 text-slate-600 md:table-cell">{{ record.notes || '—' }}</td>
                                <td class="hidden whitespace-nowrap px-5 py-4 text-slate-600 sm:table-cell">{{ record.recorded || '—' }}</td>
                                <td class="whitespace-nowrap px-2 py-4 text-right sm:px-5">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-farm-danger px-2 py-1.5 text-sm font-medium text-white transition hover:brightness-90 sm:px-2.5"
                                        :aria-label="`Delete ${record.reason} record for ${record.cow}`"
                                        @click="deleteRecord(record)"
                                    >
                                        <Trash2 class="size-4" />
                                        <span class="hidden sm:inline">Delete</span>
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="records.data.length === 0">
                                <td colspan="7" class="px-6 py-14 text-center">
                                    <p class="font-medium text-slate-700">No health or breeding records yet</p>
                                    <p class="mt-1 text-sm text-slate-500">Add a record to start tracking visits and events.</p>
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
            <HealthRecordModal :show="showRecordModal" :animals="props.animals" :today="props.today" @close="showRecordModal = false" />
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
