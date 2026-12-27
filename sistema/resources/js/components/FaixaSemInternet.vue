<script setup lang="ts">
// Faixa preta no alto de todas as telas (passo 68, opção B de docs/prototipos/sem-internet.png).
import { semInternet } from '@/lib/semInternet';
import { usePage } from '@inertiajs/vue3';
import { CloudOff } from 'lucide-vue-next';
import { computed } from 'vue';

const pagina = usePage();
// Essa tela já é o próprio aviso.
const mostrar = computed(() => semInternet.value && pagina.component !== 'SemConexao');
</script>

<template>
    <div role="status">
        <p v-if="mostrar" class="flex min-h-[38px] items-center justify-center gap-2 bg-[#121212] px-4 py-1.5 text-center text-[14px] text-white dark:bg-black">
            <CloudOff class="h-[17px] w-[17px] flex-none" aria-hidden="true" />
            <span><b>Sem internet</b><template v-if="pagina.component === 'receitas/Lista'"> · só as receitas já abertas</template></span>
        </p>
    </div>
</template>
