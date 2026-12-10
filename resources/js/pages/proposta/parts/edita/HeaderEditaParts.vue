<template>
    <div class="flex items-center justify-between gap-2 ">
        <div>
            <p :class="corTitulo"
            class="text-2xl md:text-2xl font-semibold">
                {{ title }}
            </p>
            <p class="text-base">
                {{ subTitle }}
            </p>
        </div>

        <div v-if="isAdmin"
            class="dropdown dropdown-end dropdown-hover">
            <div tabindex="0"
                role="button"
                class="btn btn-soft btn-primary">
                <component :is="FileCog" />
                Opções
            </div>
            <ul tabindex="-1"
                class="dropdown-content menu bg-base-100 rounded-box z-1 w-52 p-2 shadow-sm gap-1">

                <li v-if="regrasOpcoes.conferido">
                    <button @click.prevent="mudarStatusProposta(5)"
                        class="bg-green-100 text-green-500 hover:bg-green-300 hover:text-green-700">
                        <component :is="FileCheck" />
                        Conferido
                    </button>
                </li>

                <li v-if="regrasOpcoes.digitado">
                    <button @click.prevent="mudarStatusProposta(9)"
                        class="bg-sky-100 text-sky-600 hover:bg-sky-300 hover:text-sky-700">
                        <component :is="FilePenLine" />
                        Digitado
                    </button>
                </li>

                <li v-if="regrasOpcoes.reativar">
                    <button @click="modalReativarProposta.showModal(props.proposta)"
                     class="bg-green-100 text-green-600 hover:bg-green-300 hover:text-green-700">
                        <component :is="RotateCcw" />
                        Reativar
                    </button>
                </li>

                <li v-if="regrasOpcoes.recusar">
                    <button @click="modalRecusarProposta.showModal(props.proposta)"
                        class="bg-red-100 text-red-600 hover:bg-red-300 hover:text-red-700">
                        <component :is="FileX" />
                        Recusar
                    </button>
                </li>
            </ul>
        </div>
    </div>
    <div class="mb-5">
        <statusProposta :status="props.proposta['status_proposta']" />
    </div>

    <ModalReativarProposta ref="modalReativarProposta"/>

    <ModalRecusarProposta ref="modalRecusarProposta" />

</template>

<script setup>
import { usePage, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { FileCheck, FilePenLine, FileX, FileCog, RotateCcw } from '@lucide/vue';
import StatusProposta from '@/components/StatusProposta.vue';
import ModalRecusarProposta from '@/components/modal/ModalRecusarProposta.vue';
import ModalReativarProposta from '@/components/modal/ModalReativarProposta.vue';

const props = defineProps({
    title: String,
    subTitle: String,
    propostaId: Number,
    proposta: Object
})

const usuario = usePage().props.auth.user;

const isAdmin = computed(() => usuario.admin == 1)

const modalRecusarProposta = ref(null);
const modalReativarProposta = ref(null);

const corTitulo = computed(() => ({
    'text-error': props.proposta['status_proposta'] === 0,
    'text-primary': props.proposta['status_proposta'] != 0
}))

const regrasOpcoes = {
    conferido: props.proposta['status_proposta'] > 1 && props.proposta['status_proposta'] < 5,
    digitado: props.proposta['status_proposta'] === 7,
    recusar: props.proposta['status_proposta'] != 0 && props.proposta['status_proposta'] < 9,
    reativar: props.proposta['status_proposta'] === 0,
}

const mudarStatusProposta = (numStatus) => {
    router.patch(
        route('proposta.status.update', props.propostaId),
        {
            status: numStatus
        },
        {
            onSuccess: () => {
                window.location.reload()
            }
        }
    )
}

</script>