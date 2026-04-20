<template>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wide">Location</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wide">Date</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wide">Cash In</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wide">Voucher In</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wide">Voucher Out</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wide">Net Revenue</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-100">
                <tr v-if="results.length === 0">
                    <td colspan="6" class="px-4 py-8 text-center text-gray-400">No records match the current filters.</td>
                </tr>
                <tr v-for="(row, i) in visibleResults" :key="i" class="hover:bg-gray-50">
                    <td class="px-4 py-2">
                        <span class="font-medium text-gray-900">{{ row.location_id }}</span>
                        <span class="ml-1 text-gray-400 text-xs">{{ row.location_name }}</span>
                    </td>
                    <td class="px-4 py-2 text-gray-600">{{ row.report_date }}</td>
                    <td class="px-4 py-2 text-right text-gray-700">${{ row.cash_in }}</td>
                    <td class="px-4 py-2 text-right text-gray-700">${{ row.voucher_in }}</td>
                    <td class="px-4 py-2 text-right text-gray-700">${{ row.voucher_out }}</td>
                    <td class="px-4 py-2 text-right font-medium text-gray-900">${{ row.net_revenue }}</td>
                </tr>
            </tbody>
        </table>
        <div v-if="results.length > pageSize" class="flex items-center justify-between px-4 py-3 border-t border-gray-200 text-sm text-gray-500">
            <span>Showing {{ visibleResults.length }} of {{ results.length }}</span>
            <button
                v-if="page * pageSize < results.length"
                class="text-indigo-600 hover:text-indigo-800 font-medium"
                @click="page++"
            >
                Load more
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    results: { type: Array, required: true },
});

const pageSize = 25;
const page = ref(1);

watch(() => props.results, () => { page.value = 1; });

const visibleResults = computed(() => props.results.slice(0, page.value * pageSize));
</script>
