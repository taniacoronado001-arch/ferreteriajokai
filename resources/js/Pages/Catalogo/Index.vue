<script setup>
import { reactive, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import Campo from '../../Components/Jokai/Campo.vue';
import Paginacion from '../../Components/Jokai/Paginacion.vue';
import TarjetaProducto from '../../Components/Jokai/TarjetaProducto.vue';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    productos: { type: Object, required: true },
    categorias: { type: Array, required: true },
    filtros: { type: Object, required: true },
});

const f = reactive({ buscar: props.filtros.buscar, categoria: props.filtros.categoria });

// Consulta al servidor 350 ms después de la última tecla o cambio.
let espera;
watch(f, () => {
    clearTimeout(espera);
    espera = setTimeout(() => {
        router.get('/productos', { ...f }, { preserveState: true, preserveScroll: true, replace: true });
    }, 350);
});
</script>

<template>
    <Head title="Catálogo de productos" />

    <div class="jk-contenedor pagina">
        <h1>Catálogo de productos</h1>
        <p class="intro">Consulta precios y disponibilidad. Para cotizar crea tu cuenta gratis, agrega los productos al carrito y envíanos tu solicitud.</p>

        <div class="jk-filtros">
            <Campo v-model="f.buscar" label="Buscar" placeholder="Nombre o código del producto" />
            <Campo v-model="f.categoria" label="Categoría" type="select">
                <option value="">Todas</option>
                <option v-for="c in categorias" :key="c.id_categoria" :value="c.id_categoria">{{ c.nombre_categoria }}</option>
            </Campo>
        </div>

        <p v-if="!productos.data.length" class="jk-vacio">No encontramos productos con esa búsqueda.</p>

        <div v-else class="rejilla">
            <TarjetaProducto v-for="p in productos.data" :key="p.id" :producto="p" />
        </div>

        <Paginacion :pagina="productos" />
    </div>
</template>

<style scoped>
.pagina { padding-top: 28px; }
h1 { margin: 0 0 6px; }
.intro { margin: 0 0 20px; color: var(--jk-gris); max-width: 70ch; }
.rejilla { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 16px; }
</style>