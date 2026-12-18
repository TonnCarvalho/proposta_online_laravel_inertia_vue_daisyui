<script setup lang="ts">
import Table from '@/components/table/Table.vue';
import { formatDate } from '@/utils/dateTime';
import { maskMoney } from '@/utils/masks';
import { computed } from 'vue';

const props = defineProps({
    registroSeuNumero: {
        type: Array,
        default: () => []
    },
    totalRegistros: {
        type: Number,
        default: 0
    },
    baixando: Boolean,
    erro: {
        type: String,
        default: ''
    },
})

const emit = defineEmits(['baixar'])

const selecionados = defineModel<number[]>('selecionados', { default: () => [] })

const todosSelecionados = computed(
    () => props.registroSeuNumero.length > 0
        && selecionados.value.length === props.registroSeuNumero.length,
)

const algunsSelecionados = computed(
    () => selecionados.value.length > 0 && !todosSelecionados.value,
)

function alternarTodos(event: Event) {
    const marcado = (event.target as HTMLInputElement).checked

    selecionados.value = marcado
        ? props.registroSeuNumero.map((_, indice) => indice)
        : []
}
</script>

<template>
    <div class="flex flex-col  mt-5">
        <div class="text-xl font-semibold">
            Histórico de parcelas
        </div>

        <div class="my-3">
            <button class="btn btn-sm btn-soft"
                :disabled="!selecionados.length || baixando"
                @click="emit('baixar')">
                <span v-if="baixando"
                    class="loading loading-spinner loading-xs" />
                {{ baixando ? 'Gerando' : 'Baixar histórico' }}
            </button>

            <p v-if="erro"
                class="text-error text-sm mt-2">{{ erro }}</p>
        </div>
    </div>

    <Table>
        <template #thead>
            <tr>
                <th>
                    <label>
                        <input type="checkbox"
                            class="checkbox checkbox-sm checkbox-primary"
                            :checked="todosSelecionados"
                            :indeterminate="algunsSelecionados"
                            @change="alternarTodos" />
                    </label>
                </th>
                <th>Parcela</th>
                <th>Valor presente</th>
                <th>Data vencimento</th>
                <th>Situação</th>
            </tr>
        </template>

        <template #tbody>
            <tr v-for="(registro, indice) in registroSeuNumero"
                :key="indice">
                <td>
                    <label>
                        <input type="checkbox"
                            class="checkbox checkbox-sm checkbox-primary"
                            :value="indice"
                            v-model="selecionados" />
                    </label>
                </td>
                <td>
                    {{ `${indice + 1}/${totalRegistros}` }}
                </td>

                <td>
                    R$ {{ maskMoney(registro.valor_presente) }}
                </td>

                <td>
                    {{ formatDate(registro.data_vencimento) }}
                </td>

                <td>
                    <div class="badge badge-outline badge-sm"
                        :class="registro.situacao == 'A VENCER' ? 'badge-primary' : 'badge-error'">
                        {{ registro.situacao == 'A VENCER' ? 'A vencer' : 'Vencido' }}
                    </div>

                </td>
            </tr>
        </template>
    </Table>
</template>
