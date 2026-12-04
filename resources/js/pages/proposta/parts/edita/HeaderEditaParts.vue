<!-- HeaderAcoes -->
<script setup>
import { usePage, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { FileCheck, FilePenLine, FileX, FileCog } from '@lucide/vue';
import StatusProposta from '@/components/StatusProposta.vue';

const usuario = usePage().props.auth.user;

const isAdmin = computed(() => usuario.admin)

const props = defineProps({
    title: String,
    subTitle: String,
    propostaId: Number,
    numeroStatusProposta: Number,
})
function mudarStatusProposta(status) {
    router.patch(
        route('proposta.status.update', props.propostaId),
        {
            status: status
        },
        {
            onSuccess: () => {
                window.location.reload()
            }
        }
    )
}
</script>

<template>
    <div class="flex items-center justify-between gap-2 ">
        <div>
            <p class="text-primary text-2xl md:text-3xl font-semibold">
                {{ title }}
            </p>
            <p class="text-base">
                {{ subTitle }}
            </p>
        </div>

        <div v-if="isAdmin === 1"
            class="dropdown dropdown-end dropdown-hover">
            <div tabindex="0"
                role="button"
                class="btn btn-soft btn-primary">
                <component :is="FileCog" />
                Opções
            </div>
            <ul tabindex="-1"
                class="dropdown-content menu bg-base-100 rounded-box z-1 w-52 p-2 shadow-sm gap-1">

                <li v-if="numeroStatusProposta < 5">
                    <button @click.prevent="mudarStatusProposta(5)"
                        class="bg-green-100 text-green-500 hover:bg-green-300 hover:text-green-700">
                        <component :is="FileCheck" />
                        Conferido
                    </button>
                </li>

                <li v-if="numeroStatusProposta == 7">
                    <button @click.prevent="mudarStatusProposta(9)"
                        class="bg-sky-100 text-sky-600 hover:bg-sky-300 hover:text-sky-700">
                        <component :is="FilePenLine" />
                        Digitado
                    </button>
                </li>

                <li v-if="numeroStatusProposta != 0">
                    <a class="bg-red-100 text-red-600 hover:bg-red-300 hover:text-red-700">
                        <component :is="FileX" />
                        Recusar
                    </a>
                </li>
            </ul>
        </div>
    </div>
    <div class="mb-5">
        <statusProposta :status="numeroStatusProposta" />
    </div>
</template>