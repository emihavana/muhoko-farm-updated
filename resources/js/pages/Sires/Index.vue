<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import ConfirmDeleteModal from '@/components/Modals/ConfirmDeleteModal.vue';
import SireFormModal from '@/components/Modals/SireFormModal.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { Beef, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface Sire {
    id: number;
    name: string | null;
    breed: string | null;
    bullCode: string | null;
    notes: string | null;
}

interface SirePaginator {
    data: Sire[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
}

const props = defineProps<{
    sires: SirePaginator;
    filters: { search: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Sires', href: '/sires' }];
const search = ref(props.filters.search);
const showSireModal = ref(false);
const editingSire = ref<{
    id: number;
    name: string;
    breed: string | null;
    bull_code: string | null;
    notes: string | null;
} | null>(null);
const deleting = ref<{ itemName: string; deleteUrl: string } | null>(null);

watch(
    () => props.filters.search,
    (value) => {
        search.value = value;
    },
);

function searchSires(): void {
    router.get(route('sires.index'), { search: search.value.trim() || undefined }, { preserveState: true, preserveScroll: true, replace: true });
}

function openAddSire(): void {
    editingSire.value = null;
    showSireModal.value = true;
}

function openEditSire(sire: Sire): void {
    editingSire.value = {
        id: sire.id,
        name: sire.name ?? '',
        breed: sire.breed,
        bull_code: sire.bullCode,
        notes: sire.notes,
    };
    showSireModal.value = true;
}

function deleteSire(sire: Sire): void {
    deleting.value = {
        itemName: sire.name || sire.bullCode || `Sire #${sire.id}`,
        deleteUrl: route('sires.destroy', sire.id),
    };
}

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›');
}
</script>

<template>
    <Head title="Sires Management" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="w-full space-y-4 px-4 py-4 sm:px-6 lg:px-8">
            <header class="flex flex-col justify-between gap-3 rounded-lg bg-farm-primary px-4 py-3 text-white shadow-sm sm:flex-row sm:items-center">
                <div class="flex items-center gap-2">
                    <Beef class="h-5 w-5" aria-hidden="true" />
                    <h1 class="text-base font-semibold">Sires Management</h1>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center justify-center gap-1.5 self-start rounded-lg bg-farm-success px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:brightness-90 sm:self-auto"
                    @click="openAddSire"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    Add New Sire
                </button>
            </header>

            <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
                <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:px-6">
                    <form class="flex min-w-0 flex-1 gap-2" role="search" @submit.prevent="searchSires">
                        <label for="sire-search" class="sr-only">Search sires by name, breed, bull code, or notes</label>
                        <input
                            id="sire-search"
                            v-model="search"
                            type="search"
                            placeholder="Search by name, breed, bull code, or notes..."
                            class="min-w-0 flex-1 rounded-lg border-slate-300 text-sm shadow-sm placeholder:text-slate-400 focus:border-farm-primary focus:ring-farm-primary"
                        />
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-farm-primary px-4 py-2 text-sm font-medium text-white transition hover:brightness-90"
                        >
                            <Search class="h-4 w-4" aria-hidden="true" />
                            Search
                        </button>
                    </form>
                    <p class="text-sm text-slate-500">
                        Showing <span class="font-medium text-slate-700">{{ sires.from ?? 0 }}–{{ sires.to ?? 0 }}</span> of
                        <span class="font-medium text-slate-700">{{ sires.total }}</span> sires
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="farm-table min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                            <tr>
                                <th scope="col" class="px-2 py-3.5 font-semibold sm:px-4 md:px-6">Name</th>
                                <th scope="col" class="hidden px-2 py-3.5 font-semibold md:table-cell md:px-6">Breed</th>
                                <th scope="col" class="px-2 py-3.5 font-semibold sm:px-4 md:px-6">Bull Code</th>
                                <th scope="col" class="hidden px-2 py-3.5 font-semibold md:table-cell md:px-6">Notes</th>
                                <th scope="col" class="px-2 py-3.5 text-right font-semibold sm:px-4 md:px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="sire in sires.data" :key="sire.id" class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-2 py-3 font-medium text-slate-900 sm:px-4 md:px-6">{{ sire.name || '—' }}</td>
                                <td class="hidden whitespace-nowrap px-2 py-3 text-slate-600 md:table-cell md:px-6">{{ sire.breed || '—' }}</td>
                                <td class="whitespace-nowrap px-2 py-3 font-medium text-slate-700 sm:px-4 md:px-6">{{ sire.bullCode || '—' }}</td>
                                <td class="hidden min-w-48 px-2 py-3 text-slate-600 md:table-cell md:px-6">{{ sire.notes || '—' }}</td>
                                <td class="whitespace-nowrap px-2 py-3 sm:px-4 md:px-6">
                                    <div class="flex justify-end gap-1.5">
                                        <button
                                            type="button"
                                            @click="openEditSire(sire)"
                                            :aria-label="`Edit ${sire.name || sire.bullCode || `Sire #${sire.id}`}`"
                                            class="inline-flex items-center gap-1 rounded-md bg-farm-warning px-1.5 py-1.5 text-xs font-medium text-farm-dark hover:brightness-95 sm:px-2.5"
                                        >
                                            <Pencil class="h-3.5 w-3.5" aria-hidden="true" />
                                            <span class="hidden sm:inline">Edit</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 rounded-md bg-farm-danger px-1.5 py-1.5 text-xs font-medium text-white hover:brightness-90 sm:px-2.5"
                                            :aria-label="`Delete sire ${sire.name || sire.bullCode || `Sire #${sire.id}`}`"
                                            @click="deleteSire(sire)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                            <span class="hidden sm:inline">Delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="sires.data.length === 0">
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <p class="font-medium text-slate-700">No sires found</p>
                                    <p class="mt-1 text-sm text-slate-500">Add a sire or adjust your search.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="flex flex-col gap-3 border-t border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p class="text-sm text-slate-500">Page {{ sires.current_page }} of {{ sires.last_page }}</p>
                    <nav aria-label="Pagination" class="flex flex-wrap justify-end gap-1">
                        <template v-for="(link, index) in sires.links" :key="`${index}-${link.label}`">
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
            <SireFormModal :show="showSireModal" :sire="editingSire" @close="showSireModal = false" />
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
