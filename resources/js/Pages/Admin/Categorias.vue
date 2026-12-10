<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import Modal from '../../Components/Jokai/Modal.vue';

defineOptions({ layout: AdminLayout });
defineProps({ categorias: { type: Array, required: true } });

const abierto = ref(false);
const editando = ref(null); // null = creando; objeto = editando

const form = useForm({ nombre_categoria: '', descripcion_categoria: '', estado: 'Activo' });

const nueva = () => {
    editando.value = null;
    form.reset();
    form.clearErrors();
    abierto.value = true;
};

const editar = (c) => {
    editando.value = c;
    form.clearErrors();
    form.nombre_categoria = c.nombre_categoria;
    form.descripcion_categoria = c.descripcion_categoria ?? '';
    form.estado = c.estado;
    abierto.value = true;
};

const cerrar = () => (abierto.value = false);

const guardar = () => {
    const opciones = { preserveScroll: true, onSuccess: cerrar };

    if (editando.value) form.put(`/panel/categorias/${editando.value.id_categoria}`, opciones);
    else form.post('/panel/categorias', opciones);
};
</script>

<template>
    <Head title="Categorías" />

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 12px; flex-wrap: wrap">
        <p style="margin: 0; color: var(--jk-gris)">Las categorías no se borran: si ya no se usa, ponla en «Inactivo» y deja de verse en el sitio.</p>
        <button class="jk-btn jk-btn-primario" type="button" @click="nueva">+ Nueva categoría</button>
    </div>

    <div class="jk-tabla-caja">
        <table class="jk-tabla">
            <thead><tr><th>Categoría</th><th>Productos</th><th>Estado</th><th></th></tr></thead>
            <tbody>
                <tr v-for="c in categorias" :key="c.id_categoria">
                    <td>
                        <strong>{{ c.nombre_categoria }}</strong>
                        <span v-if="c.descripcion_categoria" class="sub">{{ c.descripcion_categoria }}</span>
                    </td>
                    <td>{{ c.productos }}</td>
                    <td><span class="jk-insignia" :class="c.estado === 'Activo' ? 'ok' : 'gris'">{{ c.estado }}</span></td>
                    <td class="der"><button class="jk-btn jk-btn-sm jk-btn-borde" type="button" @click="editar(c)">Editar</button></td>
                </tr>
                <tr v-if="!categorias.length"><td colspan="4" class="jk-vacio">No hay categorías.</td></tr>
            </tbody>
        </table>
    </div>

    <Modal :abierto="abierto" :titulo="editando ? 'Editar categoría' : 'Nueva categoría'" @cerrar="cerrar">
        <form novalidate @submit.prevent="guardar">
            <div class="jk-modal-cuerpo">
                <Campo v-model="form.nombre_categoria" label="Nombre" :error="form.errors.nombre_categoria" requerido />
                <Campo v-model="form.descripcion_categoria" label="Descripción" type="textarea" :error="form.errors.descripcion_categoria" />
                <Campo v-model="form.estado" label="Estado" type="select" :error="form.errors.estado" requerido>
                    <option>Activo</option>
                    <option>Inactivo</option>
                </Campo>
            </div>
            <div class="jk-modal-pie">
                <button class="jk-btn jk-btn-borde" type="button" @click="cerrar">Cancelar</button>
                <button class="jk-btn jk-btn-primario" type="submit" :disabled="form.processing">Guardar</button>
            </div>
        </form>
    </Modal>
</template>