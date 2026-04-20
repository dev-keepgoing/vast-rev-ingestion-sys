<template>
    <div class="flex flex-wrap gap-3 items-end">
        <div class="flex flex-col gap-1">
            <label class="text-xs font-medium text-gray-500 uppercase tracking-wide">Location</label>
            <input
                type="text"
                placeholder="e.g. LOC-001"
                :value="modelValue.location_id"
                :disabled="loading"
                class="border border-gray-300 rounded px-3 py-1.5 text-sm w-36 disabled:opacity-50"
                @input="emit('update:modelValue', { ...modelValue, location_id: $event.target.value })"
            />
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs font-medium text-gray-500 uppercase tracking-wide">Date from</label>
            <input
                type="date"
                :value="modelValue.date_from"
                :disabled="loading"
                class="border border-gray-300 rounded px-3 py-1.5 text-sm disabled:opacity-50"
                @input="emit('update:modelValue', { ...modelValue, date_from: $event.target.value })"
            />
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-xs font-medium text-gray-500 uppercase tracking-wide">Date to</label>
            <input
                type="date"
                :value="modelValue.date_to"
                :disabled="loading"
                class="border border-gray-300 rounded px-3 py-1.5 text-sm disabled:opacity-50"
                @input="emit('update:modelValue', { ...modelValue, date_to: $event.target.value })"
            />
        </div>
        <button
            :disabled="loading"
            class="bg-indigo-600 text-white px-4 py-1.5 rounded text-sm font-medium hover:bg-indigo-700 disabled:opacity-50"
            @click="emit('search')"
        >
            {{ loading ? 'Loading…' : 'Search' }}
        </button>
        <button
            :disabled="loading"
            class="text-gray-500 px-3 py-1.5 rounded text-sm hover:text-gray-700 disabled:opacity-50"
            @click="emit('clear')"
        >
            Clear
        </button>
    </div>
</template>

<script setup>
defineProps({
    modelValue: { type: Object, required: true },
    loading:    { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'search', 'clear']);
</script>
