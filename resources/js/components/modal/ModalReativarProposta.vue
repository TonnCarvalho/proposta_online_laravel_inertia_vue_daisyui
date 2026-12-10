<script setup>
import Modal from '@/components/modal/Modal.vue';
import { FileText, Info, RotateCcw, User2 } from '@lucide/vue';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';

const dialog = ref(null)
const dadosProposta = ref(null)
const propostaId = ref(null)
const formProcessing = ref(false)

function showModal(dados) {
    dadosProposta.value = dados
    propostaId.value = dados.id_proposta
    dialog.value.showModal()
}

function closeModal() {
    dialog.value.closeModal()
}

/**
 * associado.nome é usado na proposta
 * associado_nome é usado no acompanhamento.
 */
const nomeAssociado = computed(() => dadosProposta.value?.associado?.nome
    ?? dadosProposta.value?.associado_nome)


defineExpose({ showModal, closeModal })

function reativarProposta() {
    router.patch(
        route('proposta.status.reativar', propostaId.value), {
    },
        {
            preserveScroll: true,
            onStart: () => {
                formProcessing.value = true
            },
            onSuccess: () => {
                closeModal();
                window.location.reload();
            },
            onError: (error) => {
                console.log(error)
            },
            onFinish: () => {
                formProcessing.value = false
            },

        },
    )
}
</script>

<template>
    <div>
        <Modal ref="dialog">
            <template #header>
                <div class="flex items-center gap-3">
                    <span class="p-2 rounded-full bg-success/15 text-success">
                        <RotateCcw />
                    </span>
                    Reativar Proposta
                </div>
            </template>
            <template #content>
                <div class="p-3 rounded-lg bg-success/15 text-success-content mt-5">
                    <div class="flex items-center gap-3">
                        <User2 />
                        Associado:
                        <span class="font-bold">
                            {{ nomeAssociado }}
                        </span>
                    </div>
                    <div class="divider divider-success my-0"></div>
                    <div class="flex items-center gap-3">
                        <FileText />
                        Nº Proposta:
                        <span class="font-bold">
                            {{ dadosProposta?.num_proposta }}
                        </span>
                    </div>
                </div>

                <div role="alert"
                    class="alert bg-primary/15 text-primary alert-soft border-primary mt-5">
                    <Info />
                    <span class="text-base-content">
                        Está proposta voltará para o status
                        <span class="text-primary">Em Andamento</span>
                        e assinatura <span class="text-red-500">Não enviado</span>
                    </span>
                </div>
            </template>
            <template #action>
                <button @click="closeModal"
                    :disabled="formProcessing"
                    class="btn btn-soft">
                    Voltar
                </button>

                <button @click="reativarProposta"
                    :disabled="formProcessing"
                    class="btn btn-success w-1/3">
                    {{ formProcessing ? 'Reativando' : 'Reativar' }}
                </button>
            </template>
        </Modal>
    </div>
</template>
