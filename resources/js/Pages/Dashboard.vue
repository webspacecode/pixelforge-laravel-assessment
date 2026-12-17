<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    generations: Object,
    pricing: Object,
    balanceNanos: Number,
    idempotencyKey: String,
});

const form = useForm({
    prompt: '',
    size: '1024x1024',
    quality: 'medium',
    reference_images: [],
    idempotency_key: props.idempotencyKey,
});
const referenceInput = ref('');
const estimate = ref(null);
let estimateTimer;
let pollTimer;

const balance = computed(() => (props.balanceNanos / 1_000_000_000).toLocaleString(undefined, { style: 'currency', currency: 'USD' }));

function addReference() {
    if (referenceInput.value && form.reference_images.length < 4) {
        form.reference_images.push(referenceInput.value);
        referenceInput.value = '';
    }
}

async function updateEstimate() {
    if (!form.prompt.trim()) {
        estimate.value = null;
        return;
    }
    try {
        const { data } = await axios.post('/generations/estimate', form.data());
        estimate.value = data;
    } catch (_) {}
}

watch(() => [form.prompt, form.size, form.quality, form.reference_images.length], () => {
    clearTimeout(estimateTimer);
    estimateTimer = setTimeout(updateEstimate, 250);
});

function submit() {
    form.post('/generations');
}

async function refreshGeneration(generation) {
    await axios.post(`/generations/${generation.id}/refresh`);
}

onMounted(() => {
    pollTimer = setInterval(() => {
        for (const generation of props.generations.data) {
            if (['queued', 'processing'].includes(generation.status)) refreshGeneration(generation);
        }
    }, 5000);
});
onUnmounted(() => {
    clearTimeout(estimateTimer);
    clearInterval(pollTimer);
});

function buyCredits() {
    router.post('/credits/buy', { amount: 10 });
}
</script>

<template>
    <Head title="Generate" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-800">Pixelforge Studio</h2>
                <div class="flex items-center gap-3">
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-700">Balance {{ balance }}</span>
                    <button type="button" class="rounded-md border border-gray-300 px-3 py-1 text-sm font-medium" @click="buyCredits">Buy $10</button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[420px_1fr] lg:px-8">
                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h1 class="text-lg font-semibold">Create an image</h1>
                    <form class="mt-5 space-y-4" @submit.prevent="submit">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Prompt</label>
                            <textarea v-model="form.prompt" rows="5" maxlength="4000" class="mt-1 w-full rounded-lg border-gray-300" placeholder="A lighthouse on a cliff at dawn"></textarea>
                            <p v-if="form.errors.prompt" class="mt-1 text-sm text-red-600">{{ form.errors.prompt }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium">Size</label>
                                <select v-model="form.size" class="mt-1 w-full rounded-lg border-gray-300">
                                    <option>1024x1024</option>
                                    <option>1536x1024</option>
                                    <option>1024x1536</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Quality</label>
                                <select v-model="form.quality" class="mt-1 w-full rounded-lg border-gray-300">
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Reference URLs</label>
                            <div class="mt-1 flex gap-2">
                                <input v-model="referenceInput" type="url" class="min-w-0 flex-1 rounded-lg border-gray-300" placeholder="https://example.com/image.png" @keydown.enter.prevent="addReference">
                                <button type="button" class="rounded-lg border px-3" @click="addReference">Add</button>
                            </div>
                            <div v-for="(url, index) in form.reference_images" :key="url" class="mt-2 flex items-center justify-between rounded bg-gray-50 px-3 py-2 text-xs">
                                <span class="truncate">{{ url }}</span>
                                <button type="button" class="ml-2 text-red-600" @click="form.reference_images.splice(index, 1)">Remove</button>
                            </div>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3 text-sm">
                            <div class="flex justify-between"><span>Estimated provider cost</span><strong>{{ estimate ? '$' + estimate.provider : '—' }}</strong></div>
                            <div class="mt-1 flex justify-between"><span>Estimated charge (25% markup)</span><strong>{{ estimate ? '$' + estimate.user : '—' }}</strong></div>
                            <p class="mt-2 text-xs text-gray-500">Upper estimate; you are refunded if the actual charge is lower.</p>
                        </div>
                        <button type="submit" :disabled="form.processing || !form.prompt" class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white disabled:opacity-50">Generate</button>
                    </form>
                </section>

                <section>
                    <h2 class="mb-4 text-lg font-semibold">Recent generations</h2>
                    <div v-if="!generations.data.length" class="rounded-2xl border border-dashed p-12 text-center text-gray-500">No generations yet.</div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <article v-for="generation in generations.data" :key="generation.id" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                            <div class="aspect-square bg-gray-100">
                                <img v-if="generation.image_url" :src="generation.image_url" :alt="generation.prompt" class="h-full w-full object-cover">
                                <div v-else class="flex h-full items-center justify-center text-sm text-gray-500">{{ generation.status }}</div>
                            </div>
                            <div class="p-4">
                                <div class="flex items-center justify-between">
                                    <span class="rounded-full px-2 py-1 text-xs font-semibold" :class="generation.status === 'failed' ? 'bg-red-50 text-red-700' : generation.status === 'succeeded' ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700'">{{ generation.status }}</span>
                                    <button v-if="['queued','processing'].includes(generation.status)" type="button" class="text-xs text-indigo-600" @click="refreshGeneration(generation)">Refresh</button>
                                </div>
                                <p class="mt-3 line-clamp-2 text-sm font-medium">{{ generation.prompt }}</p>
                                <p v-if="generation.error" class="mt-2 text-xs text-red-600">{{ generation.error }}</p>
                <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-gray-600">
                    <span>Est. provider <strong class="block text-gray-900">${{ generation.estimated_provider }}</strong></span>
                    <span>Est. charged <strong class="block text-gray-900">${{ generation.estimated_user }}</strong></span>
                    <span>Actual provider <strong class="block text-gray-900">{{ generation.actual_provider ? '$' + generation.actual_provider : '—' }}</strong></span>
                    <span>Actual charged <strong class="block text-gray-900">{{ generation.actual_user ? '$' + generation.actual_user : generation.status === 'failed' ? '$0.000000000' : '—' }}</strong></span>
                </div>
                            </div>
                        </article>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
