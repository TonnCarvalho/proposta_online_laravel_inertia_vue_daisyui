<script setup lang="ts">
import Table from '@/components/table/Table.vue';

const itens = 10

</script>

<template>
    <div class="flex items-center justify-between mt-5">
        <div class="text-xl font-semibold">
            Histórico de parcelas
        </div>

        <div>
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
            <tr v-for="item in itens">
                <td>
                    <label>
                        <input type="checkbox"
                            class="checkbox checkbox-sm checkbox-primary" />
                    </label>
                </td>
                <td>
                   {{ item }}/10
                </td>

                <td>
                    R$ 450,00
                </td>

                <td>
                    R$ 443,70
                </td>

                <td>
                    10/01/2027
                </td>

                <td>
                    <div class="badge badge-outline badge-warning">
                        Em aberto
                    </div>

                </td>
            </tr>
        </template>
    </Table>
</template>
