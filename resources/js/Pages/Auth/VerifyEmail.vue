<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout
        titulo="Verifica tu correo"
        subtitulo="Te hemos enviado un enlace de verificación. Ábrelo para activar tu cuenta; si no te ha llegado, podemos enviarte otro."
    >
        <Head title="Verifica tu correo" />

        <div v-if="verificationLinkSent" class="mb-4 text-sm font-medium text-emerald-300" role="status">
            Te hemos enviado un nuevo enlace de verificación al correo con el que te registraste.
        </div>

        <form @submit.prevent="submit">
            <div class="mt-4 flex items-center justify-between gap-4">
                <PrimaryButton :class="{ 'opacity-60': form.processing }" :disabled="form.processing">
                    Reenviar enlace
                </PrimaryButton>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="inline-block rounded-md px-1 py-1.5 text-sm text-[#c8d0dc] underline hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-[#e2cbae]"
                >Cerrar sesión</Link>
            </div>
        </form>
    </GuestLayout>
</template>
