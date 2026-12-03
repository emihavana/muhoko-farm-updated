<script setup lang="ts">
import AnimalListPanel from '@/components/AnimalListPanel.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import ConfirmDeleteModal from '@/components/Modals/ConfirmDeleteModal.vue';
import CowFormModal from '@/components/Modals/CowFormModal.vue';
import type { BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { Beef } from 'lucide-vue-next';
import { computed, ref } from 'vue';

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

interface HerdListData {
    animals: {
        data: AnimalRow[];
        current_page: number;
        last_page: number;
        total: number;
        from: number | null;
        to: number | null;
        links: { url: string | null; label: string; active: boolean }[];
    };
    filters: { status: string; search: string };
    tabs: { key: string; label: string }[];
    counts: Record<string, number>;
    statuses: string[];
    suggestedTag: string;
    parentOptions: {
        dams: { id: number; tag: string; name: string | null }[];
        sires: { id: number; name: string; bull_code: string | null }[];
    };
}

const props = defineProps<HerdListData>();
const breadcrumbs: BreadcrumbItem[] = [{ title: 'Herd', href: '/animals' }];
const activeTabLabel = computed(() => props.tabs.find((tab) => tab.key === props.filters.status)?.label ?? 'All');
const showCowModal = ref(false);
const editingCow = ref<AnimalRow | null>(null);
const deleting = ref<DeleteIntent | null>(null);

function openAddCow(): void {
    editingCow.value = null;
    showCowModal.value = true;
}

function openEditCow(cow: AnimalRow): void {
    editingCow.value = cow;
    showCowModal.value = true;
}
</script>

<template>
    <Head title="Herd" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="w-full space-y-4 px-4 py-4 sm:px-6 lg:px-8">
            <header class="flex items-center gap-2 rounded-lg bg-farm-primary px-4 py-3 text-white shadow-sm">
                <Beef class="h-5 w-5" aria-hidden="true" />
                <h1 class="text-base font-semibold">{{ activeTabLabel }} Herd Management</h1>
            </header>

            <AnimalListPanel
                :data="props"
                @add="openAddCow"
                @edit="openEditCow"
                @delete="deleting = $event"
            />
            <CowFormModal
                :show="showCowModal"
                :cow="editingCow"
                :suggested-tag="suggestedTag"
                :statuses="statuses"
                :dams="parentOptions.dams"
                :sires="parentOptions.sires"
                @close="showCowModal = false"
            />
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
