<script setup>
import Table from '@/components/table/Table.vue';
import StatusProposta from '@/components/StatusProposta.vue';
import { formatDate, formatTime } from '@/utils/dateTime';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import Pagination from '@/components/Pagination.vue';
import { FileX } from '@lucide/vue';
import ModalRecusarProposta from '@/components/modal/ModalRecusarProposta.vue';
import { ref } from 'vue';

defineProps({
    propostas: Object
})

const modalRecusarProposta = ref(false);

</script>

<template>
    <section class="mt-5">

        <Table title="Suas propostas"
            icon="FileText">
            <template #thead>
                <tr>
                    <th>
                        Proposta
                    </th>
                    <th>
                        Associado
                    </th>
                    <th>
                        Praça
                    </th>
                    <th>
                        Situação
                    </th>
                    <th>
                        Data
                    </th>
                    <th class="flex justify-center">
                        Opções
                    </th>
                </tr>
            </template>

            <template #tbody>
                <tr class="hover:bg-base-300"
                    v-for="item in propostas.data">
                    <td>
                        <Link :href="route('proposta.edit', item.id_proposta)"
                            class="btn btn-link p-0">
                        {{ item.num_proposta }}
                        </Link>
                    </td>
                    <td>
                        <Link :href="route('proposta.edit', item.id_proposta)"
                            class="text-primary font-semibold btn-link p-0">
                        {{ item.associado.nome }}
                        </Link>
                    </td>
                    <td>
                        {{ item.origem.nome }}
                    </td>
                    <td>
                        <StatusProposta :status="item.status_proposta" />
                    </td>
                    <td>
                        {{ formatDate(item.data_proposta) }}
                        -
                        {{ formatTime(item.data_proposta) }}
                    </td>

                    <td class="flex justify-center">
                        <div class="dropdown dropdown-left dropdown-hover">
                            <div tabindex="0"
                                role="button"
                                class="btn btn-sm m-1">
                                <FontAwesomeIcon :icon="['fas', 'ellipsis-vertical']" />
                            </div>
                            <ul tabindex="-1"
                                class="dropdown-content menu bg-base-100 rounded-box z-1 w-52 p-2 shadow-sm">

                                <li v-if="item.status_proposta != 0 && item.status_proposta < 5">
                                    <button @click="modalRecusarProposta.showModal(item)"
                                        class="bg-red-100 text-red-600 hover:bg-red-300 hover:text-red-700">
                                        <component :is="FileX" />
                                        Desistir
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
            </template>
        </Table>

        <ModalRecusarProposta ref="modalRecusarProposta" />

        <Pagination :paginator="propostas" />
    </section>
</template>
