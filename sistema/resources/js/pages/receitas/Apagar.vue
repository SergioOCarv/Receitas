<script setup lang="ts">
// Confirmação antes de apagar a receita (passo 34, P47) e antes de apagar de vez, a partir
// da lixeira (34a). Sem a barra "Bom Bocado".
import CapaSemFoto from '@/components/receitas/CapaSemFoto.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    receita: { id: number; titulo: string; miniatura: string | null; tipo: string | null };
    deVez?: boolean;
}>();

const form = useForm({});
const apagar = () => form.delete(route(props.deVez ? 'receitas.de-vez' : 'receitas.destroy', props.receita.id));
const cancelar = props.deVez ? route('conta.apagadas') : route('receitas.show', props.receita.id);
</script>

<template>
    <Head title="Apagar receita" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <main class="mx-auto flex min-h-svh w-full max-w-[520px] flex-col px-[18px] pb-[max(14px,env(safe-area-inset-bottom))] text-center">
            <div class="flex flex-1 flex-col items-center justify-center py-8">
                <img v-if="receita.miniatura" :src="receita.miniatura" alt="" class="h-28 w-28 rounded-2xl object-cover" />
                <CapaSemFoto v-else :tipo="receita.tipo ?? undefined" rosquinha="left-2 top-2 w-24 opacity-85" class="h-28 w-28 rounded-2xl" />
                <p class="mt-3 max-w-full break-words font-titulo text-[17px] leading-tight">{{ receita.titulo }}</p>

                <h1 class="mt-8 font-titulo text-[22px] tracking-tight">Apagar esta receita?</h1>
                <p class="mt-2 max-w-[300px] text-[15px] leading-snug text-bb-texto-suave">
                    {{ deVez ? 'Não tem volta.' : 'Ela fica em Apagadas recentemente por 30 dias, e você pode restaurá-la nesse tempo.' }}
                </p>
            </div>

            <div class="grid gap-3">
                <button
                    type="button"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-red-600 text-base font-bold text-white disabled:opacity-60"
                    :disabled="form.processing"
                    @click="apagar"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ deVez ? 'Apagar de vez' : 'Apagar receita' }}
                </button>
                <Link :href="cancelar" class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-base font-bold">
                    Cancelar
                </Link>
            </div>
        </main>
    </div>
</template>
