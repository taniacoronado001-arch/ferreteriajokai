<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import Modal from '../../Components/Jokai/Modal.vue';

defineOptions({ layout: AdminLayout });
defineProps({
    sucursales: { type: Array, required: true },
    municipios: { type: Array, required: true },
    administradores: { type: Array, required: true },
});

const abierto = ref(false);
const editando = ref(null); // null = creando; objeto = editando

const form = useForm({
    nombre_sucursal: '',
    id_municipio: '',
    direccion_sucursal: '',
    telefono_sucursal: '',
    whatsapp_sucursal: '',
    horario_atencion: '',
    id_usuario_administrador: '',
    estado: 'Activo',
});

const nueva = () => {
    editando.value = null;
    form.reset();
    form.clearErrors();
    abierto.value = true;
};

const editar = (s) => {
    editando.value = s;
    form.clearErrors();
    form.nombre_sucursal = s.nombre_sucursal;
    form.id_municipio = s.id_municipio;
    form.direccion_sucursal = s.direccion_sucursal;
    form.telefono_sucursal = s.telefono_sucursal ?? '';
    form.whatsapp_sucursal = s.whatsapp_sucursal ?? '';
    form.horario_atencion = s.horario_atencion ?? '';
    form.id_usuario_administrador = s.id_usuario_administrador ?? '';
    form.estado = s.estado ?? 'Activo';
    abierto.value = true;
};

const cerrar = () => (abierto.value = false);

const guardar = () => {
    const opciones = { preserveScroll: true, onSuccess: cerrar };

    if (editando.value) form.put(`/panel/sucursales/${editando.value.id_sucursal}`, opciones);
    else form.post('/panel/sucursales', opciones);
};
</script>

<template>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px">
        <p style="margin: 0; color: var(--jk-gris)">Los 19 municipios de Casanare pueden tener sucursal.</p>
        <button class="jk-btn jk-btn-primario" type="button" @click="nueva">+ Nueva sucursal</button>
    </div>

    <div class="jk-tabla-caja">
        <table class="jk-tabla">
            <thead>
                <tr><th>Sucursal</th><th>Contacto</th><th>Administrador</th><th>Personal</th><th></th></tr>
            </thead>
            <tbody>
                <tr v-for="s in sucursales" :key="s.id_sucursal">
                    <td>
                        <strong>{{ s.nombre_sucursal }}</strong>
                        <span class="sub">{{ s.municipio }} · {{ s.direccion_sucursal }}</span>
                    </td>
                    <td>
                        {{ s.telefono_sucursal }}
                        <span class="sub">{{ s.whatsapp_sucursal ? 'WhatsApp ' + s.whatsapp_sucursal : 'Sin WhatsApp' }}</span>
                    </td>
                    <td>{{ s.administrador ?? '—' }}</td>
                    <td>{{ s.personal }}</td>
                    <td class="der">
                        <button class="jk-btn jk-btn-sm jk-btn-borde" type="button" @click="editar(s)">Editar</button>
                    </td>
                </tr>
                <tr v-if="!sucursales.length"><td colspan="5" class="jk-vacio">No hay sucursales.</td></tr>
            </tbody>
        </table>
    </div>

    <Modal :abierto="abierto" :titulo="editando ? 'Editar sucursal' : 'Nueva sucursal'" @cerrar="cerrar">
        <form novalidate @submit.prevent="guardar">
            <div class="jk-modal-cuerpo">
                <Campo v-model="form.nombre_sucursal" label="Nombre" :error="form.errors.nombre_sucursal" requerido />
                <div class="jk-fila">
                    <Campo v-model="form.id_municipio" label="Municipio" type="select" :error="form.errors.id_municipio" requerido>
                        <option value="" disabled>Selecciona…</option>
                        <option v-for="m in municipios" :key="m.id_municipio" :value="m.id_municipio">{{ m.nombre_municipio }}</option>
                    </Campo>
                    <Campo v-model="form.estado" label="Estado" type="select" :error="form.errors.estado" requerido>
                        <option>Activo</option>
                        <option>Inactivo</option>
                    </Campo>
                </div>
                <Campo v-model="form.direccion_sucursal" label="Dirección" :error="form.errors.direccion_sucursal" requerido />
                <div class="jk-fila">
                    <Campo v-model="form.telefono_sucursal" label="Teléfono" type="tel" :error="form.errors.telefono_sucursal" requerido />
                    <Campo v-model="form.whatsapp_sucursal" label="WhatsApp" :error="form.errors.whatsapp_sucursal" ayuda="Con indicativo, sin +: 573001234567" />
                </div>
                <Campo v-model="form.horario_atencion" label="Horario de atención" :error="form.errors.horario_atencion" placeholder="Lun–Sáb 7:00 a.m. – 6:00 p.m." />
                <Campo v-model="form.id_usuario_administrador" label="Administrador de sucursal" type="select" :error="form.errors.id_usuario_administrador" ayuda="Solo cuentas activas con ese rol.">
                    <option value="">Sin asignar</option>
                    <option v-for="a in administradores" :key="a.id_usuario" :value="a.id_usuario">{{ a.nombre_usuario }}</option>
                </Campo>
            </div>
            <div class="jk-modal-pie">
                <button class="jk-btn jk-btn-borde" type="button" @click="cerrar">Cancelar</button>
                <button class="jk-btn jk-btn-primario" type="submit" :disabled="form.processing">Guardar</button>
            </div>
        </form>
    </Modal>
</template>