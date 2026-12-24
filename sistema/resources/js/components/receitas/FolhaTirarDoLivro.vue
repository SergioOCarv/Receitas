<script setup lang="ts">
// Folha de baixo que confirma "Tirar do livro", para o dono do livro na receita de um membro (passo 46).
import { Sheet, SheetClose, SheetContent, SheetDescription, SheetTitle } from '@/components/ui/sheet';
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{ receitaId: number; autor: string }>();
const aberta = defineModel<boolean>('aberta', { required: true });

const form = useForm({});
const tirar = () => form.post(route('receitas.tirar-do-livro', props.receitaId));
</script>

<template>
    <Sheet v-model:open="aberta">
        <SheetContent side="bottom" class="rounded-t-[22px] border-bb-divisoria bg-bb-fundo px-[18px] pb-6 pt-5 text-bb-texto">
            <SheetTitle class="pr-8 text-left font-titulo text-[15px] text-bb-texto">Tirar esta receita do livro?</SheetTitle>
            <SheetDescription class="mb-4 mt-1.5 break-words text-left text-[15px] leading-snug text-bb-texto-suave">
                A receita volta para o livro pessoal de {{ autor }}. Ela não é apagada.
            </SheetDescription>
            <div class="grid gap-2.5">
                <button
                    type="button"
                    :disabled="form.processing"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-red-600 text-base font-bold text-white disabled:opacity-60"
                    @click="tirar"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Tirar do livro
                </button>
                <SheetClose class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-base font-bold">Cancelar</SheetClose>
            </div>
        </SheetContent>
    </Sheet>
</template>
