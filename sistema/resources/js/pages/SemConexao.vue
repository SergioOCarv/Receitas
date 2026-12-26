<script setup lang="ts">
// O que aparece sem internet quando a tela pedida não está no celular. É também a página base das receitas guardadas (passo 67).
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Sem internet" />

    <main class="grid min-h-svh place-items-center bg-bb-fundo px-[18px] text-center text-bb-texto">
        <div class="max-w-[320px]">
            <h1 class="mb-2 font-titulo text-[22px] tracking-tight">Sem internet</h1>
            <p class="mb-5 text-[15px] text-bb-texto-suave">Esta tela precisa de conexão. As receitas que você já abriu continuam no celular.</p>
            <a :href="route('receitas.index')" class="flex h-12 items-center justify-center rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto">Ver as receitas</a>
        </div>
    </main>
</template>
