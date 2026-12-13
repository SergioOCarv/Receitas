<script setup lang="ts">
// Campo de busca da lista (passo 39). Quem decide quando buscar é a tela.
import { Search, X } from 'lucide-vue-next';
import { ref } from 'vue';

const texto = defineModel<string>({ required: true });

const emit = defineEmits<{ buscar: [] }>();

const campo = ref<HTMLInputElement>();

// "Buscar" no teclado do celular: busca na hora e recolhe o teclado.
function enviar() {
    campo.value?.blur();
    emit('buscar');
}

function limpar() {
    texto.value = '';
    campo.value?.focus();
    emit('buscar');
}
</script>

<template>
    <form role="search" class="relative" @submit.prevent="enviar">
        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-bb-texto-suave" aria-hidden="true" />
        <input
            ref="campo"
            v-model="texto"
            type="search"
            enterkeyhint="search"
            autocomplete="off"
            maxlength="100"
            aria-label="Buscar por nome ou ingrediente"
            placeholder="Buscar por nome ou ingrediente"
            :class="texto ? 'pr-12' : 'pr-2'"
            class="block h-12 w-full rounded-xl bg-bb-campo pl-11 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja [&::-webkit-search-cancel-button]:appearance-none"
        />
        <button v-if="texto" type="button" aria-label="Limpar busca" class="absolute right-0.5 top-0.5 flex h-11 w-11 items-center justify-center text-bb-texto-suave" @click="limpar">
            <X class="h-5 w-5" aria-hidden="true" />
        </button>
    </form>
</template>
