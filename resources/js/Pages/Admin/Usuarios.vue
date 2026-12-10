<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import Modal from '../../Components/Jokai/Modal.vue';
import Paginacion from '../../Components/Jokai/Paginacion.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    usuarios: { type: Object, required: true },
    filtros: { type: Object, required: true },
    roles: { type: Array, required: true },
    sucursales: { type: Array, required: true },
    tipos: { type: Array, required: true },
    municipios: { type: Array, required: true },
});

// ---------- filtros ----------
const f = reactive({ buscar: props.filtros.buscar, rol: props.filtros.rol, estado: props.filtros.estado });

let espera;
watch(f, () => {
    clearTimeout(espera);
    espera = setTimeout(() => {
        router.get('/panel/usuarios', { ...f }, { preserveState: true, preserveScroll: true, replace: true });
    }, 350);
});

// ---------- crear / editar ----------
const abierto = ref(false);
const editando = ref(null);

const form = useForm({
    id_rol: '',
    id_sucursal: '',
    id_tipo_usuario: props.tipos[0]?.id_tipo_usuario ?? '',
    nombre_usuario: '',
    razon_social: '',
    documento: '',
    telefono: '',
    email: '',
    id_municipio: '',
    direccion: '',
});

// La sucursal solo aplica a Vendedor, Empleado y Administrador de Sucursal.
const nombreRol = computed(() => props.roles.find((r) => r.id_rol === Number(form.id_rol))?.nombre_rol ?? '');
const pideSucursal = computed(() => ['Administrador de Sucursal', 'Vendedor', 'Empleado'].includes(nombreRol.value));
const esEmpresa = computed(() => Number(form.id_tipo_usuario) !== Number(props.tipos[0]?.id_tipo_usuario));

const nuevo = () => {
    editando.value = null;
    form.reset();
    form.clearErrors();
    // Si solo puede elegir una sucursal (Administrador de Sucursal), ya viene marcada.
    if (props.sucursales.length === 1) form.id_sucursal = props.sucursales[0].id_sucursal;
    abierto.value = true;
};

const editar = (u) => {
    editando.value = u;
    form.clearErrors();
    form.id_rol = u.id_rol;
    form.id_sucursal = u.id_sucursal ?? '';
    form.id_tipo_usuario = u.id_tipo_usuario;
    form.nombre_usuario = u.nombre_usuario;
    form.razon_social = u.razon_social ?? '';
    form.documento = u.documento ?? '';
    form.telefono = u.telefono ?? '';
    form.email = u.email;
    form.id_municipio = u.id_municipio;
    form.direccion = u.direccion ?? '';
    abierto.value = true;
};

const cerrar = () => (abierto.value = false);

const guardar = () => {
    const opciones = { preserveScroll: true, onSuccess: cerrar };

    if (editando.value) form.put(`/panel/usuarios/${editando.value.id_usuario}`, opciones);
    else form.post('/panel/usuarios', opciones);
};

// ---------- acciones por fila ----------
const cambiarEstado = (u) => {
    const accion = u.estado === 'Activo' ? 'inactivar' : 'activar';
    if (!window.confirm(`¿Quieres ${accion} la cuenta de ${u.nombre_usuario}?`)) return;

    router.patch(`/panel/usuarios/${u.id_usuario}/estado`, {}, { preserveScroll: true });
};

const enviarEnlace = (u) => {
    if (!window.confirm(`Se enviará a ${u.email} un enlace para crear su contraseña. ¿Continuar?`)) return;

    router.post(`/panel/usuarios/${u.id_usuario}/enlace-contrasena`, {}, { preserveScroll: true });
};
</script>

<template>
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px">
        <p style="margin: 0; color: var(--jk-gris)">
            Las cuentas nunca se eliminan: se inactivan. El personal nuevo recibe un correo para crear su contraseña.
        </p>
        <button class="jk-btn jk-btn-primario" type="button" @click="nuevo">+ Nueva persona</button>
    </div>

    <div class="jk-filtros">
        <Campo v-model="f.buscar" label="Buscar" placeholder="Nombre, correo o documento" />
        <Campo v-model="f.rol" label="Rol" type="select">
            <option value="">Todos</option>
            <option v-for="r in roles" :key="r.id_rol" :value="r.nombre_rol">{{ r.nombre_rol }}</option>
        </Campo>
        <Campo v-model="f.estado" label="Estado" type="select">
            <option value="">Todos</option>
            <option>Activo</option>
            <option>Inactivo</option>
        </Campo>
    </div>

    <div class="jk-tabla-caja">
        <table class="jk-tabla">
            <thead><tr><th>Persona</th><th>Rol</th><th>Sucursal</th><th>Estado</th><th>Último acceso</th><th></th></tr></thead>
            <tbody>
                <tr v-for="u in usuarios.data" :key="u.id_usuario">
                    <td>
                        <strong>{{ u.nombre_usuario }}</strong>
                        <span class="sub">{{ u.email }}</span>
                    </td>
                    <td>{{ u.rol }}</td>
                    <td>{{ u.sucursal ?? '—' }}</td>
                    <td>
                        <span class="jk-insignia" :class="u.estado === 'Activo' ? 'ok' : 'gris'">{{ u.estado }}</span>
                    </td>
                    <td>{{ u.ultimo_acceso ?? 'Nunca' }}</td>
                    <td>
                        <div v-if="u.puede_editar" class="acciones">
                            <button class="jk-btn jk-btn-sm jk-btn-borde" type="button" @click="editar(u)">Editar</button>
                            <button class="jk-btn jk-btn-sm jk-btn-borde" type="button" @click="enviarEnlace(u)">Enviar enlace</button>
                            <button
                                v-if="!u.es_propio"
                                class="jk-btn jk-btn-sm"
                                :class="u.estado === 'Activo' ? 'jk-btn-peligro' : 'jk-btn-oscuro'"
                                type="button"
                                @click="cambiarEstado(u)"
                            >
                                {{ u.estado === 'Activo' ? 'Inactivar' : 'Activar' }}
                            </button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!usuarios.data.length"><td colspan="6" class="jk-vacio">No hay personas con esos filtros.</td></tr>
            </tbody>
        </table>
    </div>

    <Paginacion :pagina="usuarios" />

    <Modal :abierto="abierto" :titulo="editando ? 'Editar persona' : 'Nueva persona'" @cerrar="cerrar">
        <form novalidate @submit.prevent="guardar">
            <div class="jk-modal-cuerpo">
                <div class="jk-fila">
                    <Campo v-model="form.id_rol" label="Rol" type="select" :error="form.errors.id_rol" requerido>
                        <option value="" disabled>Selecciona…</option>
                        <option v-for="r in roles" :key="r.id_rol" :value="r.id_rol">{{ r.nombre_rol }}</option>
                    </Campo>
                    <Campo v-if="pideSucursal" v-model="form.id_sucursal" label="Sucursal" type="select" :error="form.errors.id_sucursal" requerido>
                        <option value="" disabled>Selecciona…</option>
                        <option v-for="s in sucursales" :key="s.id_sucursal" :value="s.id_sucursal">{{ s.nombre_sucursal }}</option>
                    </Campo>
                </div>

                <Campo v-model="form.id_tipo_usuario" label="Tipo de usuario" type="select" :error="form.errors.id_tipo_usuario" requerido>
                    <option v-for="t in tipos" :key="t.id_tipo_usuario" :value="t.id_tipo_usuario">{{ t.nombre_tipo_usuario }}</option>
                </Campo>
                <Campo v-model="form.nombre_usuario" label="Nombre" :error="form.errors.nombre_usuario" requerido />
                <Campo v-if="esEmpresa" v-model="form.razon_social" label="Razón social" :error="form.errors.razon_social" requerido />

                <div class="jk-fila">
                    <Campo v-model="form.documento" label="Documento" :error="form.errors.documento" />
                    <Campo v-model="form.telefono" label="Teléfono" type="tel" :error="form.errors.telefono" requerido />
                </div>
                <Campo v-model="form.email" label="Correo electrónico" type="email" :error="form.errors.email" requerido />
                <div class="jk-fila">
                    <Campo v-model="form.id_municipio" label="Municipio" type="select" :error="form.errors.id_municipio" requerido>
                        <option value="" disabled>Selecciona…</option>
                        <option v-for="m in municipios" :key="m.id_municipio" :value="m.id_municipio">{{ m.nombre_municipio }}</option>
                    </Campo>
                    <Campo v-model="form.direccion" label="Dirección" :error="form.errors.direccion" />
                </div>
            </div>
            <div class="jk-modal-pie">
                <button class="jk-btn jk-btn-borde" type="button" @click="cerrar">Cancelar</button>
                <button class="jk-btn jk-btn-primario" type="submit" :disabled="form.processing">
                    {{ editando ? 'Guardar cambios' : 'Crear e invitar' }}
                </button>
            </div>
        </form>
    </Modal>
</template>