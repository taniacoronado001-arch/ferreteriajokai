<script setup>
import { Link } from '@inertiajs/vue3';
import { claseDisponibilidad, pesos } from '../../utils/formato';

// Tarjeta de producto del catálogo. «disponibilidad» es opcional (en Inicio no se muestra).
defineProps({
    producto: { type: Object, required: true },
});
</script>

<template>
    <Link :href="`/productos/${producto.id}`" class="tarjeta">
        <div class="foto">
            <img v-if="producto.foto" :src="producto.foto" :alt="producto.nombre" loading="lazy" />
            <span v-else aria-hidden="true">{{ producto.nombre.charAt(0) }}</span>
        </div>
        <div class="datos">
            <small>{{ producto.categoria }}</small>
            <h3>{{ producto.nombre }}</h3>
            <p class="precio">
                <strong>{{ pesos(producto.precio) }}</strong>
                <span>/ {{ producto.unidad }}</span>
            </p>
            <span v-if="producto.disponibilidad" class="jk-insignia" :class="claseDisponibilidad(producto.disponibilidad)">
                {{ producto.disponibilidad }}
            </span>
        </div>
    </Link>
</template>

<style scoped>
.tarjeta {
    display: flex; flex-direction: column; overflow: hidden; text-decoration: none; color: inherit;
    background: #fff; border: 1px solid var(--jk-borde); border-radius: var(--jk-radio);
    transition: box-shadow 0.15s, border-color 0.15s;
}
.tarjeta:hover { border-color: var(--jk-negro); box-shadow: 0 6px 18px rgba(18, 20, 23, 0.12); }
.foto { aspect-ratio: 4 / 3; display: grid; place-items: center; background: #eceef1; }
.foto img { width: 100%; height: 100%; object-fit: cover; }
.foto span { font-size: 48px; font-weight: 800; color: #b5bac4; }
.datos { padding: 14px 16px 16px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
.datos small { color: var(--jk-gris); }
.datos h3 { margin: 0; font-size: 16px; line-height: 1.3; }
.precio { margin: auto 0 0; }
.precio strong { font-size: 18px; }
.precio span { color: var(--jk-gris); font-size: 13px; }
.datos .jk-insignia { align-self: flex-start; }
</style>