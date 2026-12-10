<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';

defineOptions({ layout: AuthLayout });

const props = defineProps({
    tipos: { type: Array, required: true },
    municipios: { type: Array, required: true },
});

// Por defecto, «Persona Natural» (el primer tipo de la lista).
const form = useForm({
    id_tipo_usuario: props.tipos[0]?.id_tipo_usuario ?? '',
    nombre_usuario: '',
    razon_social: '',
    documento: '',
    telefono: '',
    email: '',
    id_municipio: '',
    direccion: '',
    password: '',
    password_confirmation: '',
    acepta_datos: false,
});

const esEmpresa = computed(
    () => Number(form.id_tipo_usuario) !== Number(props.tipos[0]?.id_tipo_usuario),
);

const enviar = () => {
    form.post('/registro', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <h1 style="margin: 0 0 4px; font-size: 24px">Crear cuenta</h1>
    <p style="margin: 0 0 20px; color: var(--jk-gris)">Para cotizar y hacer seguimiento a tus pedidos.</p>

    <form novalidate @submit.prevent="enviar">
        <Campo v-model="form.id_tipo_usuario" label="Tipo de cliente" type="select" :error="form.errors.id_tipo_usuario" requerido>
            <option v-for="t in tipos" :key="t.id_tipo_usuario" :value="t.id_tipo_usuario">{{ t.nombre_tipo_usuario }}</option>
        </Campo>

        <Campo v-model="form.nombre_usuario" :label="esEmpresa ? 'Nombre del representante' : 'Nombre completo'" autocomplete="name" :error="form.errors.nombre_usuario" requerido />
        <Campo v-if="esEmpresa" v-model="form.razon_social" label="Razón social" :error="form.errors.razon_social" requerido />

        <div class="jk-fila">
            <Campo v-model="form.documento" :label="esEmpresa ? 'NIT' : 'Cédula'" :error="form.errors.documento" :ayuda="esEmpresa ? 'Ej.: 900123456-7' : 'Solo números'" requerido />
            <Campo v-model="form.telefono" label="Celular o teléfono" type="tel" autocomplete="tel" :error="form.errors.telefono" requerido />
        </div>

        <Campo v-model="form.email" label="Correo electrónico" type="email" autocomplete="email" :error="form.errors.email" requerido />

        <div class="jk-fila">
            <Campo v-model="form.id_municipio" label="Municipio" type="select" :error="form.errors.id_municipio" requerido>
                <option value="" disabled>Selecciona…</option>
                <option v-for="m in municipios" :key="m.id_municipio" :value="m.id_municipio">{{ m.nombre_municipio }}</option>
            </Campo>
            <Campo v-model="form.direccion" label="Dirección (opcional)" autocomplete="street-address" :error="form.errors.direccion" />
        </div>

        <Campo v-model="form.password" label="Contraseña" type="password" autocomplete="new-password" :error="form.errors.password" ayuda="Mínimo 8 caracteres, con letras y números." requerido />
        <Campo v-model="form.password_confirmation" label="Repite la contraseña" type="password" autocomplete="new-password" requerido />

        <label class="jk-check">
            <input v-model="form.acepta_datos" type="checkbox" />
            <span>Autorizo el tratamiento de mis datos personales por parte de Ferretería Jokai para gestionar cotizaciones, pedidos y contacto (Ley 1581 de 2012).</span>
        </label>
        <p v-if="form.errors.acepta_datos" class="jk-alerta error">{{ form.errors.acepta_datos }}</p>

        <button class="jk-btn jk-btn-primario jk-btn-bloque" type="submit" :disabled="form.processing">
            {{ form.processing ? 'Creando cuenta…' : 'Crear cuenta' }}
        </button>
    </form>

    <p style="margin: 18px 0 0; font-size: 14.5px">¿Ya tienes cuenta? <Link href="/ingresar">Ingresar</Link></p>
</template>