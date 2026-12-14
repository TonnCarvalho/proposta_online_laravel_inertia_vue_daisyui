<script setup lang="ts">
import Table from '@/components/table/Table.vue';
import { maskDate, maskMoney } from '@/utils/masks';
const props = defineProps({
    registroSeuNumero: {
        type: Array,
        default: () => []
    },
    totalRegistros: {
        type: Number,
        default: 0
    },
})

const inicioParcela = 1;
</script>

<template>
    <div class="flex flex-col  mt-5">
        <div class="text-xl font-semibold">
            Histórico de parcelas
        </div>

        <div class="mt-3">
            <button class="btn btn-sm btn-soft btn-primary mr-3">
                Salvar histórico
            </button>
            <button class="btn btn-sm btn-soft">
                Baixar histórico
            </button>
        </div>
    </div>

    <Table>
        <template #thead>
            <tr>
                <th>
                    <label>
                        <input type="checkbox"
                            checked
                            class="checkbox checkbox-sm checkbox-primary" />
                    </label>
                </th>
                <th>Parcela</th>
                <th>Valor nominal</th>
                <th>Valor presente</th>
                <th>Data vencimento</th>
                <th>Situação</th>
            </tr>
        </template>

        <template #tbody>
            <tr v-for="registro in registroSeuNumero">
                <td>
                    <label>
                        <input type="checkbox"
                            class="checkbox checkbox-sm checkbox-primary" />
                    </label>
                </td>
                <td>
                   {{ `${inicioParcela++}/${totalRegistros}` }}
                </td>

                <td>
                    R$ {{ maskMoney(registro.valor_presente) }}
                </td>

                <td>
                    R$ {{ maskMoney(registro.valor_presente) }}
                </td>

                <td>
                    {{ maskDate(registro.data_vencimento) }}
                </td>

                <td>
                    <div class="badge badge-outline"
                        :class="{
                            'badge-success': 'A vencer', 'badge-error': 'VENCIDO'
                        }">
                        {{ registro.situacao }}
                    </div>

                </td>
            </tr>
        </template>
    </Table>
</template>
