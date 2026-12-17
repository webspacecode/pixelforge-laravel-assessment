<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-[#111318] px-4 text-[#ececec]">
        <div class="w-full max-w-md">
            <div class="mb-8 flex items-center justify-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-2xl bg-gradient-to-br from-violet-500 to-cyan-400 text-lg font-black text-white">P</span>
                <span class="text-xl font-semibold">Pixelforge</span>
            </div>
            <div class="rounded-2xl border border-white/[0.08] bg-[#17191d] px-7 py-7 shadow-2xl">
                <slot />
            </div>
        </div>
    </div>
</template>
