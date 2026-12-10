<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';

defineOptions({ layout: AuthLayout });

const form = useForm({ email: '' });
const enviar = () => form.post('/olvide-contrasena');
</script>

<template>
    <h1 style="margin: 0 0 4px; font-size: 24px">Recuperar contraseña</h1>
    <p style="margin: 0 0 20px; color: var(--jk-gris)">
        Escribe tu correo y, si existe una cuenta activa, te enviaremos un enlace para crear una nueva contraseña.
    </p>

    <form novalidate @submit.prevent="enviar">
        <Campo v-model="form.email" label="Correo electrónico" type="email" autocomplete="email" :error="form.errors.email" requerido />
        <button class="jk-btn jk-btn-primario jk-btn-bloque" type="submit" :disabled="form.processing">
            {{ form.processing ? 'Enviando…' : 'Enviar enlace' }}
        </button>
    </form>

    <p style="margin: 18px 0 0; font-size: 14.5px"><Link href="/ingresar">← Volver a ingresar</Link></p>
</template>