<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';

const props = defineProps({
    perfil: { type: Object, required: true },
    tipos: { type: Array, required: true },
    municipios: { type: Array, required: true },
});

// El personal ve su cuenta dentro del panel; el cliente, dentro del sitio público.
const page = usePage();
const Layout = computed(() => (page.props.auth.usuario?.es_personal ? AdminLayout : PublicLayout));

const perfilForm = useForm({
    id_tipo_usuario: props.perfil.id_tipo_usuario,
    nombre_usuario: props.perfil.nombre_usuario ?? '',
    razon_social: props.perfil.razon_social ?? '',
    documento: props.perfil.documento ?? '',
    telefono: props.perfil.telefono ?? '',
    id_municipio: props.perfil.id_municipio,
    direccion: props.perfil.direccion ?? '',
});

const claveForm = useForm({ password_actual: '', password: '', password_confirmation: '' });

const esEmpresa = computed(() => Number(perfilForm.id_tipo_usuario) !== Number(props.tipos[0]?.id_tipo_usuario));

const guardarPerfil = () => perfilForm.put('/mi-cuenta', { preserveScroll: true });
const cambiarClave = () =>
    claveForm.put('/mi-cuenta/contrasena', {
        preserveScroll: true,
        onSuccess: () => claveForm.reset(),
        onError: () => claveForm.reset('password', 'password_confirmation'),
    });
</script>

<template>
    <component :is="Layout" titulo="Mi cuenta">
        <div class="jk-contenedor" style="max-width: 760px; padding-top: 12px; display: grid; gap: 20px">
            <section class="jk-tarjeta">
                <h2>Mis datos</h2>
                <p style="margin-top: -8px; color: var(--jk-gris)">Correo de ingreso: <strong>{{ perfil.email }}</strong></p>

                <form novalidate @submit.prevent="guardarPerfil">
                    <Campo v-model="perfilForm.id_tipo_usuario" label="Tipo de usuario" type="select" :error="perfilForm.errors.id_tipo_usuario" requerido>
                        <option v-for="t in tipos" :key="t.id_tipo_usuario" :value="t.id_tipo_usuario">{{ t.nombre_tipo_usuario }}</option>
                    </Campo>
                    <Campo v-model="perfilForm.nombre_usuario" label="Nombre" :error="perfilForm.errors.nombre_usuario" requerido />
                    <Campo v-if="esEmpresa" v-model="perfilForm.razon_social" label="Razón social" :error="perfilForm.errors.razon_social" requerido />
                    <div class="jk-fila">
                        <Campo v-model="perfilForm.documento" label="Documento / NIT" :error="perfilForm.errors.documento" />
                        <Campo v-model="perfilForm.telefono" label="Teléfono" type="tel" :error="perfilForm.errors.telefono" requerido />
                    </div>
                    <div class="jk-fila">
                        <Campo v-model="perfilForm.id_municipio" label="Municipio" type="select" :error="perfilForm.errors.id_municipio" requerido>
                            <option v-for="m in municipios" :key="m.id_municipio" :value="m.id_municipio">{{ m.nombre_municipio }}</option>
                        </Campo>
                        <Campo v-model="perfilForm.direccion" label="Dirección" :error="perfilForm.errors.direccion" />
                    </div>
                    <button class="jk-btn jk-btn-primario" type="submit" :disabled="perfilForm.processing">Guardar datos</button>
                </form>
            </section>

            <section class="jk-tarjeta">
                <h2>Cambiar contraseña</h2>
                <form novalidate @submit.prevent="cambiarClave">
                    <Campo v-model="claveForm.password_actual" label="Contraseña actual" type="password" autocomplete="current-password" :error="claveForm.errors.password_actual" requerido />
                    <Campo v-model="claveForm.password" label="Nueva contraseña" type="password" autocomplete="new-password" :error="claveForm.errors.password" requerido />
                    <Campo v-model="claveForm.password_confirmation" label="Repite la nueva contraseña" type="password" autocomplete="new-password" requerido />
                    <button class="jk-btn jk-btn-oscuro" type="submit" :disabled="claveForm.processing">Cambiar contraseña</button>
                </form>
            </section>
        </div>
    </component>
</template>