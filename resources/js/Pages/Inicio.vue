<script setup>
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../Layouts/PublicLayout.vue';
import Logo from '../Components/Jokai/Logo.vue';
import TarjetaProducto from '../Components/Jokai/TarjetaProducto.vue';

defineOptions({ layout: PublicLayout });

defineProps({
    sucursales: { type: Array, default: () => [] },
    destacados: { type: Array, default: () => [] },
});

// Enlace de WhatsApp con mensaje inicial; el número viene como 573001234567.
const wa = (s) =>
    `https://wa.me/${s.whatsapp}?text=${encodeURIComponent('Hola, quiero información de la sucursal ' + s.nombre + '.')}`;
</script>

<template>
    <section class="heroe">
        <div class="jk-contenedor heroe-grid">
            <div>
                <h1>Todo para su obra, hogar e industria en Casanare</h1>
                <p>Herramientas, materiales y ferretería en general. Consulte nuestros productos y escríbanos por WhatsApp.</p>
                <div class="botones">
                    <Link href="/productos" class="jk-btn jk-btn-primario">Ver catálogo</Link>
                    <a href="#sucursales" class="jk-btn jk-btn-borde claro">Ver sucursales</a>
                </div>
            </div>
            <Logo :ancho="320" />
        </div>
    </section>

    <section id="destacados" class="jk-contenedor bloque">
        <h2>Productos destacados</h2>
        <p v-if="!destacados.length" class="jk-vacio">Pronto publicaremos nuestro catálogo en línea.</p>
        <div v-else class="rejilla">
            <TarjetaProducto v-for="p in destacados" :key="p.id" :producto="p" />
        </div>
        <p v-if="destacados.length" class="mas"><Link href="/productos">Ver todo el catálogo →</Link></p>
    </section>

    <section id="sucursales" class="jk-contenedor bloque">
        <h2>Nuestras sucursales</h2>
        <p v-if="!sucursales.length" class="jk-vacio">Aún no hay sucursales publicadas.</p>
        <div v-else class="rejilla">
            <article v-for="s in sucursales" :key="s.id_sucursal" class="jk-tarjeta">
                <h3>{{ s.nombre }}</h3>
                <p class="dato">{{ s.municipio }} · {{ s.direccion }}</p>
                <p class="dato">Tel. {{ s.telefono }}</p>
                <p v-if="s.horario" class="dato">{{ s.horario }}</p>
                <a v-if="s.whatsapp" :href="wa(s)" target="_blank" rel="noopener noreferrer" class="jk-btn jk-btn-sm jk-btn-oscuro">
                    Escribir por WhatsApp
                </a>
            </article>
        </div>
    </section>
</template>

<style scoped>
.heroe { background: radial-gradient(circle at 75% 30%, #2c313a 0%, var(--jk-negro) 65%); color: #fff; padding: 48px 0; }
.heroe-grid { display: grid; grid-template-columns: 1.3fr 1fr; gap: 32px; align-items: center; }
.heroe h1 { margin: 0 0 12px; font-size: clamp(28px, 4vw, 42px); line-height: 1.15; }
.heroe p { margin: 0 0 20px; color: #d7dae1; font-size: 18px; max-width: 52ch; }
.bloque { padding-top: 40px; }
.bloque h2 { margin: 0 0 16px; }
.rejilla { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
.dato { color: var(--jk-gris); }
.jk-tarjeta h3 { margin: 4px 0 10px; font-size: 17px; }
.dato { margin: 0 0 6px; font-size: 14.5px; }
.botones { display: flex; gap: 12px; flex-wrap: wrap; }
.claro { color: #fff; border-color: #4a505b; }
.claro:hover { border-color: #fff; }
.mas { margin: 16px 0 0; font-weight: 600; }
@media (max-width: 760px) {
    .heroe-grid { grid-template-columns: 1fr; }
    .heroe-grid :deep(.jk-logo) { display: none; }
}
</style>