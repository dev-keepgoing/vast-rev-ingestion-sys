<template>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div v-for="card in cards" :key="card.label" class="bg-white rounded-lg border border-gray-200 p-4">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wide">{{ card.label }}</p>
            <p class="mt-1 text-xl font-semibold text-gray-900">{{ card.value }}</p>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    summary: { type: Object, required: true },
});

const cards = computed(() => [
    { label: 'Net Revenue',   value: `$${props.summary.total_net_revenue}` },
    { label: 'Cash In',       value: `$${props.summary.total_cash_in}` },
    { label: 'Voucher In',    value: `$${props.summary.total_voucher_in}` },
    { label: 'Voucher Out',   value: `$${props.summary.total_voucher_out}` },
    { label: 'Locations',     value: props.summary.location_count },
    { label: 'Records',       value: props.summary.record_count },
]);
</script>
