<script setup>
import { reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import Modal from '../../Components/Jokai/Modal.vue';
import Paginacion from '../../Components/Jokai/Paginacion.vue';
import { pesos } from '../../utils/formato';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    productos: { type: Object, required: true },
    filtros: { type: Object, required: true },
    categorias: { type: Array, required: true },
    marcas: { type: Array, required: true },
    unidades: { type: Array, required: true },
});

// ---------- filtros ----------
const f = reactive({ buscar: props.filtros.buscar, categoria: props.filtros.categoria, estado: props.filtros.estado });

let espera;
watch(f, () => {
    clearTimeout(espera);
    espera = setTimeout(() => {
        router.get('/panel/productos', { ...f }, { preserveState: true, preserveScroll: true, replace: true });
    }, 350);
});

// ---------- crear / editar ----------
const abierto = ref(false);
const editando = ref(null);
const fotoActual = ref(null);
const entradaFoto = ref(null);

const form = useForm({
    codigo_producto: '',
    nombre_producto: '',
    descripcion: '',
    caracteristicas: '',
    precio_producto: '',
    id_categoria: '',
    id_marca: '',
    id_unidad_medida: '',
    peso: '',
    fotografia: null,
    destacado: '0',
    estado: 'Activo',
});

const limpiarFoto = () => {
    form.fotografia = null;
    if (entradaFoto.value) entradaFoto.value.value = '';
};

const nuevo = () => {
    editando.value = null;
    fotoActual.value = null;
    form.reset();
    form.clearErrors();
    limpiarFoto();
    abierto.value = true;
};

const editar = (p) => {
    editando.value = p;
    fotoActual.value = p.foto;
    form.clearErrors();
    form.codigo_producto = p.codigo_producto;
    form.nombre_producto = p.nombre_producto;
    form.descripcion = p.descripcion ?? '';
    form.caracteristicas = p.caracteristicas ?? '';
    form.precio_producto = p.precio_producto;
    form.id_categoria = p.id_categoria;
    form.id_marca = p.id_marca ?? '';
    form.id_unidad_medida = p.id_unidad_medida;
    form.peso = p.peso ?? '';
    form.destacado = p.destacado ? '1' : '0';
    form.estado = p.estado;
    limpiarFoto();
    abierto.value = true;
};

const cerrar = () => (abierto.value = false);

const guardar = () => {
    // Con archivos hay que enviar el formulario como «multipart». Para editar se envía por POST
    // con _method=PUT, porque los navegadores no envían archivos usando PUT.
    const opciones = { forceFormData: true, preserveScroll: true, onSuccess: cerrar };

    if (editando.value) {
        form.transform((d) => ({ ...d, _method: 'put' })).post(`/panel/productos/${editando.value.id_producto}`, opciones);
    } else {
        form.transform((d) => d).post('/panel/productos', opciones);
    }
};
</script>

<template>
    <Head title="Productos" />

    <div class="jk-filtros">
        <Campo v-model="f.buscar" label="Buscar" placeholder="Nombre o código" />
        <Campo v-model="f.categoria" label="Categoría" type="select">
            <option value="">Todas</option>
            <option v-for="c in categorias" :key="c.id_categoria" :value="c.id_categoria">{{ c.nombre_categoria }}</option>
        </Campo>
        <Campo v-model="f.estado" label="Estado" type="select">
            <option value="">Todos</option>
            <option>Activo</option>
            <option>Inactivo</option>
        </Campo>
        <button class="jk-btn jk-btn-primario" type="button" @click="nuevo">+ Nuevo producto</button>
    </div>

    <div class="jk-tabla-caja">
        <table class="jk-tabla">
            <thead><tr><th>Producto</th><th>Categoría</th><th class="der">Precio</th><th>Estado</th><th></th></tr></thead>
            <tbody>
                <tr v-for="p in productos.data" :key="p.id_producto">
                    <td>
                        <div class="prod">
                            <img v-if="p.foto" :src="p.foto" alt="" width="44" height="44" />
                            <span v-else class="sin-foto" aria-hidden="true">{{ p.nombre_producto.charAt(0) }}</span>
                            <div>
                                <strong>{{ p.nombre_producto }}</strong>
                                <span class="sub">{{ p.codigo_producto }}<template v-if="p.destacado"> · ★ Destacado</template></span>
                            </div>
                        </div>
                    </td>
                    <td>{{ p.categoria }}</td>
                    <td class="der">{{ pesos(p.precio_producto) }} <span class="sub">/ {{ p.unidad }}</span></td>
                    <td><span class="jk-insignia" :class="p.estado === 'Activo' ? 'ok' : 'gris'">{{ p.estado }}</span></td>
                    <td class="der"><button class="jk-btn jk-btn-sm jk-btn-borde" type="button" @click="editar(p)">Editar</button></td>
                </tr>
                <tr v-if="!productos.data.length"><td colspan="5" class="jk-vacio">No hay productos con ese filtro.</td></tr>
            </tbody>
        </table>
    </div>

    <Paginacion :pagina="productos" />

    <Modal :abierto="abierto" :titulo="editando ? 'Editar producto' : 'Nuevo producto'" @cerrar="cerrar">
        <form novalidate @submit.prevent="guardar">
            <div class="jk-modal-cuerpo">
                <div class="jk-fila">
                    <Campo v-model="form.codigo_producto" label="Código" :error="form.errors.codigo_producto" ayuda="Referencia interna o código de barras." requerido />
                    <Campo v-model="form.id_unidad_medida" label="Se vende por" type="select" :error="form.errors.id_unidad_medida" requerido>
                        <option value="" disabled>Selecciona…</option>
                        <option v-for="u in unidades" :key="u.id_unidad_medida" :value="u.id_unidad_medida">{{ u.nombre_unidad }} ({{ u.abreviatura }})</option>
                    </Campo>
                </div>
                <Campo v-model="form.nombre_producto" label="Nombre" :error="form.errors.nombre_producto" requerido />
                <div class="jk-fila">
                    <Campo v-model="form.id_categoria" label="Categoría" type="select" :error="form.errors.id_categoria" requerido>
                        <option value="" disabled>Selecciona…</option>
                        <option v-for="c in categorias" :key="c.id_categoria" :value="c.id_categoria">
                            {{ c.nombre_categoria }}{{ c.estado === 'Inactivo' ? ' (inactiva)' : '' }}
                        </option>
                    </Campo>
                    <Campo v-model="form.id_marca" label="Marca" type="select" :error="form.errors.id_marca">
                        <option value="">Sin marca</option>
                        <option v-for="m in marcas" :key="m.id_marca" :value="m.id_marca">{{ m.nombre_marca }}</option>
                    </Campo>
                </div>
                <div class="jk-fila">
                    <Campo v-model="form.precio_producto" label="Precio (IVA incluido)" type="number" :error="form.errors.precio_producto" ayuda="En pesos, por unidad de venta." requerido />
                    <Campo v-model="form.peso" label="Peso por unidad (kg)" type="number" :error="form.errors.peso" />
                </div>
                <Campo v-model="form.descripcion" label="Descripción" type="textarea" :error="form.errors.descripcion" />
                <Campo v-model="form.caracteristicas" label="Características" type="textarea" :error="form.errors.caracteristicas" ayuda="Medidas, material, potencia…" />

                <div class="jk-campo" :class="{ 'con-error': form.errors.fotografia }">
                    <label for="foto">Fotografía</label>
                    <img v-if="fotoActual && !form.fotografia" :src="fotoActual" alt="Foto actual" class="vista" />
                    <input
                        id="foto"
                        ref="entradaFoto"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        @input="form.fotografia = $event.target.files[0] ?? null"
                    />
                    <p class="ayuda">JPG, PNG o WebP de hasta 2 MB. Si no eliges una, se conserva la actual.</p>
                    <p v-if="form.errors.fotografia" class="error">{{ form.errors.fotografia }}</p>
                </div>

                <div class="jk-fila">
                    <Campo v-model="form.destacado" label="¿Destacado en el inicio?" type="select" :error="form.errors.destacado">
                        <option value="0">No</option>
                        <option value="1">Sí</option>
                    </Campo>
                    <Campo v-model="form.estado" label="Estado" type="select" :error="form.errors.estado" requerido>
                        <option>Activo</option>
                        <option>Inactivo</option>
                    </Campo>
                </div>
            </div>
            <div class="jk-modal-pie">
                <button class="jk-btn jk-btn-borde" type="button" @click="cerrar">Cancelar</button>
                <button class="jk-btn jk-btn-primario" type="submit" :disabled="form.processing">Guardar</button>
            </div>
        </form>
    </Modal>
</template>

<style scoped>
.prod { display: flex; align-items: center; gap: 12px; }
.prod img, .sin-foto { width: 44px; height: 44px; border-radius: 8px; object-fit: cover; flex: none; }
.sin-foto { display: grid; place-items: center; background: #eceef1; color: #8c93a3; font-weight: 800; }
.vista { width: 120px; height: 90px; object-fit: cover; border-radius: 8px; border: 1px solid var(--jk-borde); }
</style>