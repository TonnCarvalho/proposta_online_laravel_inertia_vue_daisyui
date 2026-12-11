<script setup>
import Input from '@/components/form/Input.vue';
import { useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    errors: Object,
})
const errors = usePage().props.errors;

const form = useForm({
    cod_corretor: '',
    password: '',
    remember: '',
})
const submit = () => {
    form.post(route('auth.store'), {
        onFinish: () => form.reset('password')
    })
}
</script>

<template>
    <section class="bg-gray-50">
        <div class="flex flex-col items-center justify-center px-6 py-8 mx-auto md:h-screen lg:py-0">

            <div class="w-full bg-white rounded-lg shadow md:mt-0 sm:max-w-md xl:p-0">
                <div class="p-6 space-y-4 md:space-y-6 sm:p-8">
                    <a href="#"
                        class="flex items-center justify-center mb-6 text-2xl font-semibold text-gray-900">
                        <img class="w-8 h-8 mr-2"
                            src="https://flowbite.s3.amazonaws.com/blocks/marketing-ui/logo.svg"
                            alt="logo">
                        Empresa
                    </a>
                    <form class="space-y-4 md:space-y-6"
                        @submit.prevent="submit">

                        <Input label="Código"
                            name="cod_corretor"
                            placeholder="1000"
                            v-model="form.cod_corretor"
                            :icon="['far', 'user']"
                            :error="errors.cod_corretor" />

                        <Input label="Senha"
                            name="password"
                            type="password"
                            v-model="form.password"
                            placeholder="••••••••"
                            :icon="['fas', 'lock']" />

                        <div v-if="props.errors.credentials"
                            role="alert"
                            class="alert alert-error alert-soft flex justify-center">
                            <span>
                                {{ props.errors.credentials }}
                            </span>
                        </div>

                        <button type="submit"
                            class="btn btn-primary w-full">
                            <FontAwesomeIcon :icon="['fas', 'arrow-right-to-bracket']" />
                            Entrar
                        </button>

                        <p class="text-sm font-light text-gray-500">
                            Quer ser um corretor ou um associado?
                            <a href="#"
                                class="link link-accent">
                                Fale conosco
                            </a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </section>
</template>
