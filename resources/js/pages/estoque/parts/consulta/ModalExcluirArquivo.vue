<script setup>
import Modal from '@/components/modal/Modal.vue';
import { Trash } from '@lucide/vue';
import axios from 'axios';
import { ref } from 'vue';

const emit = defineEmits(['excluido'])

const dialog = ref(null)
const arquivo = ref(null)
const excluindo = ref(false)
const erro = ref('')

/**
 * Abre o modal para confirmar a exclusão do arquivo recebido.
 */
function showModal(dados) {
    arquivo.value = dados
    erro.value = ''
    dialog.value.showModal()
}

/**
 * Fecha o modal.
 */
function closeModal() {
    dialog.value.closeModal()
}

defineExpose({ showModal, closeModal })

/**
 * Exclui no servidor e avisa o componente pai, que tira o arquivo da lista.
 */
async function excluirArquivo() {
    excluindo.value = true
    erro.value = ''

    try {
        await axios.delete(arquivo.value.url_excluir)
        emit('excluido', arquivo.value)
        closeModal()
    } catch {
        erro.value = 'Não foi possível excluir o arquivo.'
    } finally {
        excluindo.value = false
    }
}
</script>

<template>
    <Modal ref="dialog">
        <template #header>
            <div class="flex items-center gap-3">
                <span class="p-2 rounded-full bg-error/15 text-error">
                    <Trash />
                </span>
                Excluir arquivo
            </div>
        </template>

        <template #content>
            <p>Esta ação não pode ser desfeita.</p>
            <p class="font-bold break-all mt-2">{{ arquivo?.nome }}</p>

            <p v-if="erro"
                class="text-error text-sm mt-3">{{ erro }}</p>
        </template>

        <template #action>
            <button @click="closeModal"
                :disabled="excluindo"
                class="btn btn-soft">
                Voltar
            </button>

            <button @click="excluirArquivo"
                :disabled="excluindo"
                class="btn btn-error w-1/3">
                {{ excluindo ? 'Excluindo' : 'Excluir' }}

                <span v-if="excluindo"
                    class="loading loading-spinner loading-sm" />
            </button>
        </template>
    </Modal>
</template>
