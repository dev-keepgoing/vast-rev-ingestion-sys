<template>
    <div class="min-h-screen bg-gray-100">
        <header class="bg-white border-b border-gray-200 px-6 py-4">
            <h1 class="text-lg font-semibold text-gray-900">Vast — Revenue Dashboard</h1>
        </header>

        <main class="max-w-7xl mx-auto px-6 py-6 space-y-6">
            <div class="bg-white rounded-lg border border-gray-200 px-6 py-4">
                <FilterBar v-model="filters" :loading="loading" @search="search" @clear="clear" />
            </div>

            <div v-if="error" class="bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm">
                {{ error }}
            </div>

            <template v-if="data">
                <SummaryCards :summary="data.summary" />

                <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-sm font-medium text-gray-700">Revenue Records</h2>
                    </div>
                    <RevenueTable :results="data.results" />
                </div>

                <ReconciliationPanel :filters="filters" />
            </template>

            <div v-else-if="!loading && !error" class="text-center text-gray-400 py-16 text-sm">
                Use the filters above and click Search to load revenue data.
            </div>
        </main>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { fetchDashboard } from '../api.js';
import FilterBar           from './FilterBar.vue';
import SummaryCards        from './SummaryCards.vue';
import RevenueTable        from './RevenueTable.vue';
import ReconciliationPanel from './ReconciliationPanel.vue';

const filters = ref({ location_id: '', date_from: '', date_to: '' });
const loading = ref(false);
const error   = ref(null);
const data    = ref(null);

async function search() {
    loading.value = true;
    error.value   = null;
    try {
        data.value = await fetchDashboard(filters.value);
    } catch (e) {
        error.value = e.message;
        data.value  = null;
    } finally {
        loading.value = false;
    }
}

function clear() {
    filters.value = { location_id: '', date_from: '', date_to: '' };
    data.value    = null;
    error.value   = null;
}
</script>
