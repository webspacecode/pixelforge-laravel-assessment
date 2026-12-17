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
const generations = ref(props.generations.data.map((generation) => ({ ...generation })));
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
watch(() => props.generations.data, (items) => {
    generations.value = items.map((generation) => ({ ...generation }));
});
watch(() => props.idempotencyKey, (key) => {
    form.idempotency_key = key;
});

function submit() {
    form.post('/generations', {
        preserveScroll: true,
        onSuccess: () => {
            form.prompt = '';
            form.reference_images = [];
            form.idempotency_key = props.idempotencyKey;
        },
    });
}

async function refreshGeneration(generation) {
    try {
        const { data } = await axios.post(`/generations/${generation.id}/refresh`);
        const index = generations.value.findIndex((item) => item.id === generation.id);
        if (index >= 0) generations.value[index] = data.generation;
    } catch (_) {}
}

onMounted(() => {
    pollTimer = setInterval(() => {
        for (const generation of generations.value) {
            if (['queued', 'processing'].includes(generation.status)) refreshGeneration(generation);
        }
    }, 3000);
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
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-[0.18em] text-violet-400">Creative workspace</p>
                    <h2 class="mt-1 text-lg font-semibold">Image studio</h2>
                </div>
                <div class="flex items-center gap-2">
                    <span class="rounded-lg border border-emerald-400/15 bg-emerald-400/[0.08] px-3 py-2 text-xs font-medium text-emerald-300">Balance {{ balance }}</span>
                    <button type="button" class="rounded-lg border border-white/[0.10] px-3 py-2 text-xs font-medium text-zinc-200 hover:bg-white/[0.05]" @click="buyCredits">Add $10</button>
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-[1500px] px-4 py-6 sm:px-6">
            <div class="grid gap-6 lg:grid-cols-[390px_minmax(0,1fr)]">
                <aside class="lg:sticky lg:top-24 lg:h-fit">
                    <form class="rounded-2xl border border-white/[0.08] bg-[#17191d] p-5 shadow-xl shadow-black/10" @submit.prevent="submit">
                        <div>
                            <label class="mb-2 block text-xs font-medium uppercase tracking-wider text-zinc-400">Prompt</label>
                            <textarea v-model="form.prompt" rows="6" maxlength="4000" class="w-full resize-none rounded-xl text-sm leading-6" placeholder="Describe the image you want to create..."></textarea>
                            <p v-if="form.errors.prompt" class="mt-2 text-sm text-rose-400">{{ form.errors.prompt }}</p>
                        </div>
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-2 block text-xs font-medium text-zinc-400">Size</label>
                                <select v-model="form.size" class="w-full rounded-xl text-sm">
                                    <option>1024x1024</option>
                                    <option>1536x1024</option>
                                    <option>1024x1536</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-2 block text-xs font-medium text-zinc-400">Quality</label>
                                <select v-model="form.quality" class="w-full rounded-xl text-sm">
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="mb-2 block text-xs font-medium text-zinc-400">Reference URLs <span class="text-zinc-600">optional</span></label>
                            <div class="flex gap-2">
                                <input v-model="referenceInput" type="url" class="min-w-0 flex-1 rounded-xl text-sm" placeholder="https://..." @keydown.enter.prevent="addReference">
                                <button type="button" class="rounded-xl border border-white/[0.10] px-3 text-sm text-zinc-300 hover:bg-white/[0.05]" @click="addReference">Add</button>
                            </div>
                            <div v-for="(url, index) in form.reference_images" :key="url" class="mt-2 flex items-center justify-between rounded-lg bg-white/[0.04] px-3 py-2 text-xs text-zinc-400">
                                <span class="truncate">{{ url }}</span>
                                <button type="button" class="ml-2 text-rose-400" @click="form.reference_images.splice(index, 1)">Remove</button>
                            </div>
                        </div>
                        <div class="mt-5 rounded-xl border border-white/[0.06] bg-black/10 p-3 text-xs">
                            <div class="flex justify-between text-zinc-400"><span>Estimated provider</span><strong class="text-zinc-200">{{ estimate ? '$' + estimate.provider : '—' }}</strong></div>
                            <div class="mt-2 flex justify-between text-zinc-400"><span>Your estimated charge</span><strong class="text-violet-300">{{ estimate ? '$' + estimate.user : '—' }}</strong></div>
                        </div>
                        <button type="submit" :disabled="form.processing || !form.prompt" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-violet-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-violet-950/20 transition hover:bg-violet-500 disabled:cursor-not-allowed disabled:opacity-40">
                            <span v-if="form.processing">Queueing...</span>
                            <span v-else>Generate</span>
                        </button>
                    </form>
                </aside>

                <section>
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-zinc-300">Your generations</h2>
                        <span class="text-xs text-zinc-600">{{ generations.length }} total</span>
                    </div>
                    <div v-if="!generations.length" class="grid min-h-72 place-items-center rounded-2xl border border-dashed border-white/[0.08] text-sm text-zinc-500">Your creations will appear here.</div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <article v-for="generation in generations" :key="generation.id" class="group overflow-hidden rounded-2xl border border-white/[0.08] bg-[#17191d] shadow-lg shadow-black/10">
                            <div class="relative aspect-square overflow-hidden bg-[#111318]">
                                <img v-if="generation.image_url" :src="generation.image_url" :alt="generation.prompt" class="h-full w-full object-cover">
                                <div v-else class="flex h-full flex-col items-center justify-center gap-3 text-zinc-500">
                                    <div v-if="generation.status !== 'failed'" class="h-7 w-7 animate-spin rounded-full border-2 border-violet-400/20 border-t-violet-400"></div>
                                    <span class="text-xs font-medium uppercase tracking-widest">{{ generation.status }}</span>
                                </div>
                            </div>
                            <div class="p-4">
                                <div class="flex items-center justify-between">
                                    <span class="rounded-full px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide" :class="generation.status === 'failed' ? 'bg-rose-400/10 text-rose-300' : generation.status === 'succeeded' ? 'bg-emerald-400/10 text-emerald-300' : 'bg-violet-400/10 text-violet-300'">{{ generation.status }}</span>
                                    <button v-if="['queued','processing'].includes(generation.status)" type="button" class="text-[11px] text-zinc-500 hover:text-zinc-300" @click="refreshGeneration(generation)">Check now</button>
                                </div>
                                <p class="mt-3 line-clamp-2 min-h-10 text-sm leading-5 text-zinc-300">{{ generation.prompt }}</p>
                                <p v-if="generation.error" class="mt-2 text-xs text-rose-400">{{ generation.error }}</p>
                                <div class="mt-3 grid grid-cols-2 gap-x-3 border-t border-white/[0.06] pt-3 text-[11px] text-zinc-500">
                                    <span>Estimate <strong class="ml-1 text-zinc-300">${{ generation.estimated_user }}</strong></span>
                                    <span>Actual <strong class="ml-1 text-zinc-300">{{ generation.actual_user ? '$' + generation.actual_user : generation.status === 'failed' ? '$0.000000000' : '—' }}</strong></span>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
