<script setup lang="ts">
// Os dois jeitos de pôr a foto: a câmera na hora ou a galeria. Sem o "capture", o Android decide
// o que mostrar, e em muitos aparelhos a câmera nem aparece.
import { Camera, Image } from 'lucide-vue-next';

defineEmits<{ escolher: [evento: Event] }>();

const botao =
    'flex h-12 cursor-pointer items-center justify-center gap-2 rounded-xl bg-bb-campo text-[14px] font-bold focus-within:ring-2 focus-within:ring-bb-laranja';
</script>

<template>
    <div class="grid grid-cols-2 gap-3">
        <label :class="botao">
            <Camera class="h-4 w-4" />
            Tirar foto
            <input type="file" accept="image/*" capture="environment" class="sr-only" @change="$emit('escolher', $event)" />
        </label>
        <label :class="botao">
            <Image class="h-4 w-4" />
            Galeria
            <input type="file" accept="image/*" class="sr-only" @change="$emit('escolher', $event)" />
        </label>
    </div>
</template>
