<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';

defineOptions({ layout: AuthLayout });

// «token» y «email» llegan desde el controlador (vienen del enlace del correo).
const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const enviar = () => {
    form.post('/restablecer-contrasena', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <h1 style="margin: 0 0 4px; font-size: 24px">Crear nueva contraseña</h1>
    <p style="margin: 0 0 20px; color: var(--jk-gris)">Mínimo 8 caracteres, con letras y números.</p>

    <form novalidate @submit.prevent="enviar">
        <Campo v-model="form.email" label="Correo electrónico" type="email" autocomplete="email" :error="form.errors.email" requerido />
        <Campo v-model="form.password" label="Nueva contraseña" type="password" autocomplete="new-password" :error="form.errors.password" requerido />
        <Campo v-model="form.password_confirmation" label="Repite la contraseña" type="password" autocomplete="new-password" requerido />

        <p v-if="form.errors.token" class="jk-alerta error">{{ form.errors.token }}</p>

        <button class="jk-btn jk-btn-primario jk-btn-bloque" type="submit" :disabled="form.processing">
            {{ form.processing ? 'Guardando…' : 'Guardar contraseña' }}
        </button>
    </form>

    <p style="margin: 18px 0 0; font-size: 14.5px"><Link href="/olvide-contrasena">Pedir un enlace nuevo</Link></p>
</template>