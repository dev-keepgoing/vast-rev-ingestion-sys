<template>
    <div class="border border-gray-200 rounded-lg">
        <button
            class="w-full flex items-center justify-between px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50 rounded-lg"
            @click="open = !open"
        >
            <span>
                Reconciliation
                <span v-if="data && data.summary.discrepancies > 0" class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                    {{ data.summary.discrepancies }} discrepanc{{ data.summary.discrepancies === 1 ? 'y' : 'ies' }}
                </span>
                <span v-else-if="data && data.summary.matched > 0" class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">
                    All matched
                </span>
            </span>
            <svg :class="['w-4 h-4 transition-transform', open ? 'rotate-180' : '']" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div v-if="open" class="border-t border-gray-200">
            <div v-if="loading" class="px-4 py-6 text-center text-sm text-gray-400">Loading…</div>
            <div v-else-if="error" class="px-4 py-4 text-sm text-red-600">{{ error }}</div>
            <div v-else-if="!data || data.results.length === 0" class="px-4 py-6 text-center text-sm text-gray-400">No reconciliation data for current filters.</div>
            <table v-else class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wide">Location</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wide">Date</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wide">Expected</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wide">Actual</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wide">Variance</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wide">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    <tr v-for="(row, i) in data.results" :key="i" class="hover:bg-gray-50">
                        <td class="px-4 py-2 text-gray-900">{{ row.location_id }}</td>
                        <td class="px-4 py-2 text-gray-600">{{ row.report_date }}</td>
                        <td class="px-4 py-2 text-right text-gray-700">${{ row.expected_net_revenue }}</td>
                        <td class="px-4 py-2 text-right text-gray-700">${{ row.actual_net_revenue }}</td>
                        <td :class="['px-4 py-2 text-right font-medium', parseFloat(row.variance) < 0 ? 'text-red-600' : parseFloat(row.variance) > 0 ? 'text-green-600' : 'text-gray-500']">
                            {{ parseFloat(row.variance) > 0 ? '+' : '' }}{{ row.variance }}
                        </td>
                        <td class="px-4 py-2 text-center">
                            <span :class="['inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium', row.status === 'discrepancy' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700']">
                                {{ row.status }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { fetchReconciliation } from '../api.js';

const props = defineProps({
    filters: { type: Object, required: true },
});

const open    = ref(false);
const loading = ref(false);
const error   = ref(null);
const data    = ref(null);

async function load() {
    loading.value = true;
    error.value   = null;
    try {
        const reconcileFilters = {};
        if (props.filters.location_id) reconcileFilters.location_id = props.filters.location_id;
        if (props.filters.date_from)   reconcileFilters.date = props.filters.date_from;
        data.value = await fetchReconciliation(reconcileFilters);
    } catch (e) {
        error.value = e.message;
    } finally {
        loading.value = false;
    }
}

watch(open, (isOpen) => { if (isOpen) load(); });
watch(() => props.filters, () => { if (open.value) load(); }, { deep: true });
</script>
