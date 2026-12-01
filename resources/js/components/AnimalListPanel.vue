<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Search, Trash2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

interface AnimalRow {
    id: number;
    tag: string;
    name: string | null;
    breed: string | null;
    status: string;
    dob: string | null;
    age: string | null;
    expected_calving_date: string | null;
    lactation_number: number;
    dam_id: number | null;
    sire_id: number | null;
}

interface DeleteIntent {
    itemName: string;
    deleteUrl: string;
}

interface PageLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface AnimalPaginator {
    data: AnimalRow[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PageLink[];
}

interface HerdListData {
    animals: AnimalPaginator;
    filters: {
        status: string;
        search: string;
    };
    statuses: string[];
    parentOptions: {
        dams: { id: number; tag: string; name: string | null }[];
        sires: { id: number; name: string; bull_code: string | null }[];
    };
}

const props = defineProps<{ data: HerdListData }>();
const emit = defineEmits<{
    add: [];
    edit: [animal: AnimalRow];
    delete: [intent: DeleteIntent];
}>();

const search = ref(props.data.filters.search);

watch(
    () => props.data.filters.search,
    (value) => {
        search.value = value;
    },
);

const statusClass: Record<string, string> = {
    Pregnant: 'bg-farm-warning text-farm-dark ring-farm-warning',
    Lactating: 'bg-farm-success text-white ring-farm-success',
    Dry: 'bg-farm-warning text-farm-dark ring-farm-warning',
    Heifer: 'bg-farm-info text-farm-dark ring-farm-info',
    Calf: 'bg-farm-info text-farm-dark ring-farm-info',
    Bull: 'bg-farm-secondary text-white ring-farm-secondary',
    Sold: 'bg-farm-danger text-white ring-farm-danger',
};

function visitList(): void {
    router.get(
        route('animals.index'),
        {
            status: props.data.filters.status === 'all' ? undefined : props.data.filters.status,
            search: search.value.trim() || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function requestDelete(animal: AnimalRow): void {
    emit('delete', {
        itemName: animal.name ? `${animal.name} (${animal.tag})` : animal.tag,
        deleteUrl: route('animals.destroy', animal.id),
    });
}

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›');
}
</script>

<template>
    <section class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:px-6">
            <form class="flex min-w-0 flex-1 gap-2" role="search" @submit.prevent="visitList()">
                <label for="animal-search" class="sr-only">Search by tag, name, or breed</label>
                <input
                    id="animal-search"
                    v-model="search"
                    type="search"
                    placeholder="Search by tag, name, or breed..."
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
            <button
                v-if="data.filters.status === 'all'"
                type="button"
                class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-farm-success px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:brightness-90"
                @click="emit('add')"
            >
                <Plus class="h-4 w-4" aria-hidden="true" />
                Add New Cow
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="farm-table min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-farm-dark text-xs uppercase tracking-wide text-white">
                    <tr>
                        <th scope="col" class="px-2 py-3 font-semibold sm:px-4 md:px-6">Tag</th>
                        <th scope="col" class="px-2 py-3 font-semibold sm:px-4 md:px-6">Name</th>
                        <th scope="col" class="hidden px-2 py-3 font-semibold md:table-cell md:px-6">Breed</th>
                        <th scope="col" class="px-2 py-3 font-semibold sm:px-4 md:px-6">Status</th>
                        <th scope="col" class="hidden px-2 py-3 font-semibold md:table-cell md:px-6">Age</th>
                        <th scope="col" class="px-2 py-3 text-right font-semibold sm:px-4 md:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <tr v-for="animal in data.animals.data" :key="animal.id" class="transition hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-2 py-3 font-semibold text-slate-900 sm:px-4 md:px-6">{{ animal.tag }}</td>
                        <td class="whitespace-nowrap px-2 py-3 text-slate-700 sm:px-4 md:px-6">
                            <Link :href="route('animals.show', animal.id)" class="text-farm-primary underline">{{ animal.name || '—' }}</Link>
                        </td>
                        <td class="hidden whitespace-nowrap px-2 py-3 text-slate-600 md:table-cell md:px-6">{{ animal.breed || '—' }}</td>
                        <td class="whitespace-nowrap px-2 py-3 sm:px-4 md:px-6">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset"
                                :class="statusClass[animal.status] ?? 'bg-farm-secondary text-white ring-farm-secondary'"
                            >
                                {{ animal.status }}
                            </span>
                        </td>
                        <td class="hidden whitespace-nowrap px-2 py-3 tabular-nums text-slate-600 md:table-cell md:px-6">
                            {{ animal.age || '—' }}
                        </td>
                        <td class="whitespace-nowrap px-2 py-3 sm:px-4 md:px-6">
                            <div class="flex justify-end gap-1.5">
                                <Link
                                    :href="route('animals.show', animal.id)"
                                    :aria-label="`View ${animal.tag}`"
                                    class="inline-flex items-center gap-1 rounded-md bg-farm-primary px-1.5 py-1.5 text-xs font-medium text-white hover:brightness-90 sm:px-2"
                                >
                                    <Eye class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span class="hidden sm:inline">View</span>
                                </Link>
                                <button
                                    type="button"
                                    @click="emit('edit', animal)"
                                    :aria-label="`Edit ${animal.tag}`"
                                    class="hidden items-center gap-1 rounded-md bg-farm-warning px-1.5 py-1.5 text-xs font-medium text-farm-dark hover:brightness-95 sm:inline-flex sm:px-2"
                                >
                                    <Pencil class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span class="hidden sm:inline">Edit</span>
                                </button>
                                <button
                                    type="button"
                                    :aria-label="`Delete ${animal.tag}`"
                                    class="hidden items-center gap-1 rounded-md bg-farm-danger px-1.5 py-1.5 text-xs font-medium text-white hover:brightness-90 sm:inline-flex sm:px-2"
                                    @click="requestDelete(animal)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                    <span class="hidden sm:inline">Delete</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="data.animals.data.length === 0">
                        <td colspan="6" class="px-3 py-14 text-center sm:px-6">
                            <p class="font-medium text-slate-700">No animals found</p>
                            <p class="mt-1 text-sm text-slate-500">Try another search or choose a different herd tab.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <footer class="flex flex-col gap-3 border-t border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p class="text-sm text-slate-500">
                Showing {{ data.animals.from ?? 0 }}–{{ data.animals.to ?? 0 }} of {{ data.animals.total }} animals · Page
                {{ data.animals.current_page }} of {{ data.animals.last_page }}
            </p>
            <nav aria-label="Pagination" class="flex flex-wrap justify-end gap-1">
                <template v-for="(link, index) in data.animals.links" :key="`${index}-${link.label}`">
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
