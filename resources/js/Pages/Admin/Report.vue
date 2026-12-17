<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
defineProps({ rows: Array, usage: Object });
</script>

<template>
    <Head title="Admin report" />
    <AuthenticatedLayout>
        <template #header><h2 class="text-xl font-semibold">Operator report</h2></template>
        <div class="mx-auto max-w-7xl py-8 px-4 text-zinc-300 sm:px-6 lg:px-8">
            <div class="mb-6 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-white/[0.08] bg-[#17191d] p-4"><p class="text-sm text-zinc-500">Pixelforge cost</p><p class="mt-1 text-2xl font-bold text-white">${{ usage?.total?.cost_usd ?? '0.000000000' }}</p></div>
                <div class="rounded-xl border border-white/[0.08] bg-[#17191d] p-4"><p class="text-sm text-zinc-500">Provider generations</p><p class="mt-1 text-2xl font-bold text-white">{{ usage?.total?.generations ?? 0 }}</p></div>
            </div>
            <div class="overflow-x-auto rounded-xl border border-white/[0.08] bg-[#17191d]">
                <table class="min-w-full divide-y">
                    <thead><tr class="text-left text-xs uppercase text-gray-500"><th class="px-4 py-3">Date</th><th>User</th><th>Charged</th><th>Provider cost</th><th>Profit</th></tr></thead>
                    <tbody class="divide-y">
                        <tr v-for="(row, index) in rows" :key="index"><td class="px-4 py-3">{{ row.date }}</td><td>{{ row.name }}<span class="block text-xs text-gray-500">{{ row.user }}</span></td><td>${{ row.charged }}</td><td>${{ row.provider_cost }}</td><td>${{ row.profit }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
