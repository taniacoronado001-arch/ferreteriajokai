<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';

defineOptions({ layout: AuthLayout });

const form = useForm({ email: '', password: '', remember: false });

// Si una cuenta inactiva es sacada del sistema, el aviso llega en errors.login.
const page = usePage();
const errorGeneral = computed(() => form.errors.login || page.props.errors?.login || '');

const enviar = () => {
    form.post('/ingresar', {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <h1 style="margin: 0 0 4px; font-size: 24px">Ingresar</h1>
    <p style="margin: 0 0 20px; color: var(--jk-gris)">Accede con tu correo y contraseña.</p>

    <div v-if="errorGeneral" class="jk-alerta error" role="alert"><span>{{ errorGeneral }}</span></div>

    <form novalidate @submit.prevent="enviar">
        <Campo v-model="form.email" label="Correo electrónico" type="email" autocomplete="email" :error="form.errors.email" requerido />
        <Campo v-model="form.password" label="Contraseña" type="password" autocomplete="current-password" :error="form.errors.password" requerido />

        <label class="jk-check">
            <input v-model="form.remember" type="checkbox" />
            <span>Mantener la sesión iniciada en este equipo</span>
        </label>

        <button class="jk-btn jk-btn-primario jk-btn-bloque" type="submit" :disabled="form.processing">
            {{ form.processing ? 'Ingresando…' : 'Ingresar' }}
        </button>
    </form>

    <p style="margin: 18px 0 0; font-size: 14.5px">
        <Link href="/olvide-contrasena">¿Olvidaste tu contraseña?</Link><br />
        ¿Aún no tienes cuenta? <Link href="/registro">Crear cuenta</Link>
    </p>
</template>