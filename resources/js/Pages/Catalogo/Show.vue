<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import TarjetaProducto from '../../Components/Jokai/TarjetaProducto.vue';
import { claseDisponibilidad, pesos } from '../../utils/formato';

defineOptions({ layout: PublicLayout });

const props = defineProps({
    producto: { type: Object, required: true },
    sucursales: { type: Array, default: () => [] },
    relacionados: { type: Array, default: () => [] },
});

const usuario = computed(() => usePage().props.auth.usuario);

// Productos por unidad: de 1 en 1. Por metro, kilo, libra o litro: se permiten decimales.
const form = useForm({ cantidad: 1 });

const agregar = () => form.post(`/carrito/productos/${props.producto.id}`, { preserveScroll: true });
</script>

<template>
    <Head :title="producto.nombre" />

    <div class="jk-contenedor pagina">
        <p class="jk-migas"><Link href="/productos">Catálogo</Link> › {{ producto.categoria }} › {{ producto.nombre }}</p>

        <div class="ficha">
            <div class="foto">
                <img v-if="producto.foto" :src="producto.foto" :alt="producto.nombre" />
                <span v-else aria-hidden="true">{{ producto.nombre.charAt(0) }}</span>
            </div>

            <div>
                <small class="codigo">Código {{ producto.codigo }}<template v-if="producto.marca"> · {{ producto.marca }}</template></small>
                <h1>{{ producto.nombre }}</h1>
                <p class="precio">
                    <strong>{{ pesos(producto.precio) }}</strong>
                    <span>/ {{ producto.unidad_nombre?.toLowerCase() ?? producto.unidad }} · IVA incluido</span>
                </p>

                <p v-if="producto.descripcion" class="texto">{{ producto.descripcion }}</p>

                <div class="comprar jk-tarjeta">
                    <form v-if="usuario?.es_cliente" novalidate @submit.prevent="agregar">
                        <label for="cantidad"><strong>Cantidad</strong> ({{ producto.unidad }})</label>
                        <div class="fila">
                            <input
                                id="cantidad"
                                v-model="form.cantidad"
                                class="jk-cantidad"
                                type="number"
                                :min="producto.permite_decimales ? 0.01 : 1"
                                :step="producto.permite_decimales ? 0.01 : 1"
                                inputmode="decimal"
                            />
                            <button class="jk-btn jk-btn-primario" type="submit" :disabled="form.processing">Agregar al carrito</button>
                        </div>
                        <p v-if="form.errors.cantidad" class="error">{{ form.errors.cantidad }}</p>
                    </form>

                    <p v-else-if="usuario" class="aviso">Las cuentas del personal no hacen cotizaciones. Usa una cuenta de cliente.</p>

                    <p v-else class="aviso">
                        Para cotizar necesitas una cuenta.
                        <Link href="/ingresar">Ingresa</Link> o <Link href="/registro">crea tu cuenta</Link>; es gratis.
                    </p>
                </div>
            </div>
        </div>

        <div class="bloques">
            <section v-if="producto.caracteristicas" class="jk-tarjeta">
                <h2>Características</h2>
                <p class="texto">{{ producto.caracteristicas }}</p>
                <p v-if="producto.peso" class="texto">Peso por {{ producto.unidad }}: {{ producto.peso }} kg</p>
            </section>

            <section class="jk-tarjeta">
                <h2>Disponibilidad por sucursal</h2>
                <p v-if="!sucursales.length" class="jk-vacio">Sin sucursales activas.</p>
                <ul v-else class="lista">
                    <li v-for="s in sucursales" :key="s.sucursal">
                        <span>{{ s.sucursal }} <small>{{ s.municipio }}</small></span>
                        <span class="jk-insignia" :class="claseDisponibilidad(s.disponibilidad)">{{ s.disponibilidad }}</span>
                    </li>
                </ul>
                <p class="nota">«Consultar» significa que la sucursal aún no ha registrado su inventario: pregúntanos por WhatsApp.</p>
            </section>
        </div>

        <section v-if="relacionados.length" class="relacionados">
            <h2>Productos relacionados</h2>
            <div class="rejilla">
                <TarjetaProducto v-for="r in relacionados" :key="r.id" :producto="r" />
            </div>
        </section>
    </div>
</template>

<style scoped>
.pagina { padding-top: 24px; }
.ficha { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 28px; align-items: start; }
.foto { aspect-ratio: 4 / 3; display: grid; place-items: center; background: #eceef1; border-radius: var(--jk-radio); overflow: hidden; border: 1px solid var(--jk-borde); }
.foto img { width: 100%; height: 100%; object-fit: cover; }
.foto span { font-size: 96px; font-weight: 800; color: #b5bac4; }
.codigo { color: var(--jk-gris); }
h1 { margin: 4px 0 10px; font-size: clamp(24px, 3.5vw, 32px); line-height: 1.2; }
.precio { margin: 0 0 14px; }
.precio strong { font-size: 30px; }
.precio span { color: var(--jk-gris); margin-left: 6px; }
.texto { margin: 0 0 14px; line-height: 1.6; white-space: pre-line; }
.comprar { margin-top: 8px; }
.fila { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-top: 8px; }
.error { margin: 8px 0 0; color: var(--jk-error); font-weight: 600; font-size: 14px; }
.aviso { margin: 0; color: var(--jk-gris); }
.bloques { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px; margin-top: 28px; }
.lista { list-style: none; margin: 0; padding: 0; }
.lista li { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 9px 0; border-top: 1px solid var(--jk-borde); }
.lista li:first-child { border-top: 0; }
.lista small { color: var(--jk-gris); margin-left: 4px; }
.nota { margin: 10px 0 0; font-size: 13px; color: var(--jk-gris); }
.relacionados { margin-top: 36px; }
.relacionados h2 { margin: 0 0 14px; }
.rejilla { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 16px; }
@media (max-width: 760px) { .ficha { grid-template-columns: 1fr; } }
</style>