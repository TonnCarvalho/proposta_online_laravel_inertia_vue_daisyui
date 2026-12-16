<script setup>
import { formatDate } from '@/utils/dateTime';
import { Search } from '@lucide/vue';
import { ref, computed } from 'vue';

const props = defineProps({
    dataUploadEstoque: String
})

const emit = defineEmits(['buscar'])

const seuNumero = ref('')

const buscar = () => {
    const valor = seuNumero.value.trim();
    if (valor) emit('buscar', valor);
}

const estoqueAtualizado = computed(() => {
    if (!props.dataUploadEstoque) return false

    const dataUpload = new Date(props.dataUploadEstoque.replace(' ', 'T'))

    return dataUpload.toDateString() === new Date().toDateString()
})

</script>

<template>
    <div>
        <div class="grid grid-cols-1 md:grid-cols-2 items-center border-b border-base-content/20 pb-5 mb-5">

            <div class="flex flex-col">
                <legend class="label">
                    Pesquisa
                    <span class="text-error">*</span>
                </legend>
                <div class="join">
                    <input type="text"
                        v-model="seuNumero"
                        class="input join-item w-2xs"
                        placeholder="Nº da proposta ou CCB" />

                    <button @click.prevent="buscar"
                        class="btn btn-primary join-item">
                        <component :is="Search" />
                    </button>
                </div>
            </div>

            <div class="md:ms-auto mt-3">
                <div class="badge badge-ghost mr-2">
                    Estoque de: {{ formatDate(dataUploadEstoque) }}
                </div>

                <div :class="estoqueAtualizado ? 'badge-success' : 'badge-error'"
                    class="badge badge-soft">
                    {{ estoqueAtualizado ? 'Atualizado' : 'Desatualizado' }}
                </div>
            </div>

        </div>
    </div>
</template>