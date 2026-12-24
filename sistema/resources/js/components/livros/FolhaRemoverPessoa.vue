<script setup lang="ts">
// Folha de baixo que confirma a saída de um membro, para o dono do livro (passo 45).
import { Sheet, SheetClose, SheetContent, SheetDescription, SheetTitle } from '@/components/ui/sheet';
import type { ParticipanteDoLivro } from '@/types/livros';
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{ livroId: number }>();

/** Quem vai sair; nulo é a folha fechada. */
const pessoa = defineModel<ParticipanteDoLivro | null>('pessoa', { required: true });

// O nome continua na tela enquanto a folha desce.
const nome = ref('');
watch(pessoa, (nova) => nova && (nome.value = nova.nome));

const form = useForm({});
const remover = () => {
    if (!pessoa.value) return;
    form.delete(route('livros.membros.destroy', [props.livroId, pessoa.value.id]), { preserveScroll: true, onSuccess: () => (pessoa.value = null) });
};
</script>

<template>
    <Sheet :open="pessoa !== null" @update:open="(abrir) => !abrir && (pessoa = null)">
        <SheetContent side="bottom" class="rounded-t-[22px] border-bb-divisoria bg-bb-fundo px-[18px] pb-6 pt-5 text-bb-texto">
            <SheetTitle class="break-words pr-8 text-left font-titulo text-[15px] text-bb-texto">Remover {{ nome }} do livro?</SheetTitle>
            <SheetDescription class="mb-4 mt-1.5 break-words text-left text-[15px] leading-snug text-bb-texto-suave">
                As receitas que {{ nome }} criou voltam para o livro pessoal dessa pessoa.
            </SheetDescription>
            <div class="grid gap-2.5">
                <button
                    type="button"
                    :disabled="form.processing"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-red-600 text-base font-bold text-white disabled:opacity-60"
                    @click="remover"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Remover do livro
                </button>
                <SheetClose class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-base font-bold">Cancelar</SheetClose>
            </div>
        </SheetContent>
    </Sheet>
</template>
