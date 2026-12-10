<script setup>
import Table from '@/components/table/Table.vue';
import StatusProposta from '@/components/StatusProposta.vue';
import StatusAssinatura from '@/components/StatusAssinatura.vue';
import primeiroNome from '@/utils/primiroNome'
import { Link, usePage } from '@inertiajs/vue3';
import { EllipsisVertical, FilePen, RefreshCcw, RotateCcw, Trash } from '@lucide/vue';
import ModalStatusProposta from './ModalStatusProposta.vue';
import ModalStatusAssinatura from './ModalStatusAssinatura.vue';
import { ref } from 'vue';
import ModalRecusarProposta from '@/components/modal/ModalRecusarProposta.vue';
import ModalReativarProposta from '@/components/modal/ModalReativarProposta.vue';

const props = defineProps({
    propostas: Object,
    statusProposta: Array,
})

const page = usePage();

const idUsuarioAcompanhamento = page.props.auth.user.id_usuario;

const modalStatusProposta = ref(null)
const modalStatusAssinatura = ref(null)
const modalRecusarProposta = ref(null);
const modalReativarProposta = ref(null)

</script>

<template>
    <Table title="Propostas">
        <template #thead>
            <tr class="relative">
                <td>Conferente</td>
                <td>Proposta</td>
                <td>Associado</td>
                <td>CPF</td>
                <td>Situação</td>
                <td>Assinatura</td>
                <td>Praça</td>
                <td>Órgão</td>
                <td class="sticky right-0 bg-base-100">Ação</td>
            </tr>
        </template>

        <template #tbody>
            <tr class="hover:bg-base-300"
                v-for="proposta in propostas.data"
                :key="proposta.id_proposta">

                <td>
                    <Link :href="route('proposta.edit', proposta.id_proposta)">
                        <span class="badge"
                            :class="{
                                'badge-primary badge-soft': idUsuarioAcompanhamento == proposta.acompanhamento_id_usuario,
                                'badge-soft': idUsuarioAcompanhamento != proposta.acompanhamento_id_usuario
                            }">
                            {{ primeiroNome(proposta?.usuarios_nome_acompanhamento) }}
                        </span>
                    </Link>
                </td>

                <td class="text-center p-2">
                    <Link :href="route('proposta.edit', proposta.id_proposta)">
                        {{ proposta?.num_proposta }}
                    </Link>
                </td>

                <td class="text-primary max-w-60 truncate p-2">
                    <Link :href="route('proposta.edit', proposta.id_proposta)">
                        {{ proposta?.associado_nome }}
                    </Link>
                </td>

                <td class="whitespace-nowrap p-2">
                    <Link :href="route('proposta.edit', proposta.id_proposta)">
                        {{ proposta?.cpf }}
                    </Link>
                </td>

                <td class="p-2">
                    <Link :href="route('proposta.edit', proposta.id_proposta)">
                        <StatusProposta :status="proposta?.status_proposta" />
                    </Link>
                </td>

                <td class="p-2">
                    <Link :href="route('proposta.edit', proposta.id_proposta)">
                        <StatusAssinatura :status="proposta?.status_assinatura" />
                    </Link>
                </td>

                <td class="whitespace-nowrap p-2">
                    <Link :href="route('proposta.edit', proposta.id_proposta)">
                        {{ proposta?.origem_nome }}
                    </Link>
                </td>

                <td class="truncate max-w-40 p-2">
                    <Link :href="route('proposta.edit', proposta.id_proposta)">
                        {{ proposta?.orgaos_nome }}
                    </Link>
                </td>

                <td class="dropdown dropdown-left sticky right-0 bg-base-100">
                    <div tabindex="0"
                        role="button"
                        class="btn btn-sm btn-ghost">
                        <EllipsisVertical />
                    </div>
                    <ul tabindex="-1"
                        class="dropdown-content menu bg-base-100 rounded-box z-1 w-40 p-2 shadow-sm">
                        <li v-if="proposta.status_proposta != 0">
                            <button @click="modalStatusProposta.showModal(proposta)"
                                class="text-primary hover:bg-primary/10">
                                <RefreshCcw />
                                Situação
                            </button>
                        </li>

                        <li v-if="proposta.status_proposta != 0">
                            <button @click="modalStatusAssinatura.showModal(proposta)"
                                class="text-orange-500 hover:bg-orange-100">
                                <FilePen />
                                Assinatura
                            </button>
                        </li>

                        <li v-if="proposta.status_proposta != 0 &&
                            proposta.status_proposta < 10">
                            <button @click="modalRecusarProposta.showModal(proposta)"
                                class="text-red-500  hover:bg-red-100">
                                <Trash />
                                Recusar
                            </button>
                        </li>

                        <li v-if="proposta.status_proposta == 0">
                            <button @click="modalReativarProposta.showModal(proposta)"
                                class="text-green-500  hover:bg-green-100">
                                <RotateCcw />
                                Reativar
                            </button>
                        </li>
                    </ul>
                </td>
            </tr>
        </template>
    </Table>

    <ModalStatusProposta ref="modalStatusProposta" />

    <ModalStatusAssinatura ref="modalStatusAssinatura" />
    
    <ModalRecusarProposta ref="modalRecusarProposta"/>

    <ModalReativarProposta ref="modalReativarProposta" />

</template>