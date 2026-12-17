<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const menuOpen = ref(false);
</script>

<template>
    <div class="min-h-screen bg-[#111318] text-[#ececec]">
        <nav class="sticky top-0 z-30 border-b border-white/[0.07] bg-[#17191d]/95 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-[1500px] items-center justify-between px-4 sm:px-6">
                <div class="flex items-center gap-8">
                    <Link :href="route('generations.index')" class="flex items-center gap-2.5">
                        <span class="grid h-8 w-8 place-items-center rounded-xl bg-gradient-to-br from-violet-500 to-cyan-400 text-sm font-black text-white shadow-lg shadow-violet-950/30">P</span>
                        <span class="font-semibold tracking-tight">Pixelforge</span>
                    </Link>
                    <div class="hidden items-center gap-1 sm:flex">
                        <Link :href="route('generations.index')" class="rounded-lg bg-white/[0.07] px-3 py-2 text-sm text-white">Studio</Link>
                        <Link :href="route('profile.edit')" class="rounded-lg px-3 py-2 text-sm text-zinc-400 hover:bg-white/[0.05] hover:text-white">Profile</Link>
                    </div>
                </div>
                <div class="relative">
                    <button type="button" class="flex items-center gap-2 rounded-xl border border-white/[0.08] bg-white/[0.04] px-3 py-2 text-sm" @click="menuOpen = !menuOpen">
                        <span class="grid h-6 w-6 place-items-center rounded-full bg-violet-500 text-xs font-bold">{{ $page.props.auth.user.name.charAt(0) }}</span>
                        <span class="hidden sm:inline">{{ $page.props.auth.user.name }}</span>
                    </button>
                    <div v-if="menuOpen" class="absolute right-0 mt-2 w-44 rounded-xl border border-white/[0.08] bg-[#202227] p-1.5 shadow-2xl">
                        <Link :href="route('profile.edit')" class="block rounded-lg px-3 py-2 text-sm text-zinc-300 hover:bg-white/[0.07]">Profile</Link>
                        <Link :href="route('logout')" method="post" as="button" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-zinc-300 hover:bg-white/[0.07]">Log out</Link>
                    </div>
                </div>
            </div>
        </nav>

        <header v-if="$slots.header" class="border-b border-white/[0.05]">
            <div class="mx-auto max-w-[1500px] px-4 py-5 sm:px-6">
                <slot name="header" />
            </div>
        </header>
        <main><slot /></main>
    </div>
</template>
