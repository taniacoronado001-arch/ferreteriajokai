<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Alerta from '../Components/Jokai/Alerta.vue';

// Recibe «titulo» solo para poder usarse igual que AdminLayout (ver MiCuenta.vue).
defineProps({ titulo: { type: String, default: '' } });

const page = usePage();
const usuario = computed(() => page.props.auth.usuario);
const contacto = computed(() => page.props.contacto);
const menuAbierto = ref(false);
const enCarrito = computed(() => page.props.carrito ?? 0);

// Botón flotante: abre WhatsApp con el mensaje ya escrito.
const urlWhatsapp = computed(() => {
    if (!contacto.value?.whatsapp_sucursal) return null;

    const texto = encodeURIComponent('Hola Ferretería Jokai, quiero información.');
    return `https://wa.me/${contacto.value.whatsapp_sucursal}?text=${texto}`;
});
</script>

<template>
    <div class="sitio">
        <header class="cabecera">
            <div class="jk-contenedor barra">
                <Link href="/" class="marca" aria-label="Ferretería Jokai, inicio">
                    <img src="/images/favicon.png" alt="" width="44" height="44" />
                    <span class="nombre"><small>FERRETERÍA</small><span class="palabra">JOK<b>AI</b></span></span>
                </Link>

                <button class="burger" type="button" aria-label="Abrir menú" @click="menuAbierto = !menuAbierto">☰</button>

                <nav class="menu" :class="{ abierto: menuAbierto }" @click="menuAbierto = false">
                    <Link href="/">Inicio</Link>
                    <Link href="/productos">Productos</Link>
                    <a href="/#sucursales">Sucursales</a>

                    <template v-if="usuario">
                        <Link v-if="usuario.es_personal" href="/panel">Panel</Link>
                        <template v-if="usuario.es_cliente">
                            <Link href="/mis-cotizaciones">Mis cotizaciones</Link>
                            <Link href="/mis-pedidos">Mis pedidos</Link>
                            <Link href="/carrito" class="carrito">
                                Carrito<b v-if="enCarrito > 0">{{ enCarrito }}</b>
                            </Link>
                        </template>
                        <Link href="/mi-cuenta">Mi cuenta</Link>
                        <Link href="/cerrar-sesion" method="post" as="button" class="jk-btn jk-btn-sm jk-btn-borde salir">
                            Cerrar sesión
                        </Link>
                    </template>
                    <template v-else>
                        <Link href="/ingresar">Ingresar</Link>
                        <Link href="/registro" class="jk-btn jk-btn-sm jk-btn-primario">Crear cuenta</Link>
                    </template>
                </nav>
            </div>
        </header>

        <div class="jk-contenedor" style="padding-top: 18px">
            <Alerta />
        </div>

        <main>
            <slot />
        </main>

        <footer class="pie">
            <div class="jk-contenedor">
                <strong>Ferretería Jokai</strong> · Casanare, Colombia ·
                <span>Todo para su obra, hogar e industria</span>
            </div>
        </footer>

        <a
            v-if="urlWhatsapp"
            :href="urlWhatsapp"
            class="whatsapp"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Escribir por WhatsApp"
        >
            <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">
                <path fill="currentColor" d="M12 3C7 3 3 6.6 3 11c0 2 .8 3.7 2.2 5L4 21l5.2-1.6c.9.3 1.8.4 2.8.4 5 0 9-3.6 9-8s-4-8-9-8z" />
            </svg>
            <span>WhatsApp</span>
        </a>
    </div>
</template>

<style scoped>
.sitio { min-height: 100vh; display: flex; flex-direction: column; }
main { flex: 1; }

.cabecera { background: var(--jk-negro); border-bottom: 4px solid var(--jk-amarillo); position: sticky; top: 0; z-index: 40; }
.barra { display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 68px; }

.marca { display: flex; align-items: center; gap: 12px; text-decoration: none; color: #fff; }
.marca img { border-radius: 8px; }
.nombre { display: flex; flex-direction: column; line-height: 1; font-size: 24px; font-weight: 800; letter-spacing: 0.08em; }
.nombre small { font-size: 10.5px; font-weight: 600; letter-spacing: 0.3em; color: #c9ccd3; margin-bottom: 3px; }
.nombre b { color: var(--jk-amarillo); }

.menu { display: flex; align-items: center; gap: 22px; }
.menu a { color: #e8eaee; text-decoration: none; font-weight: 600; font-size: 15px; }
.menu a:hover { color: var(--jk-amarillo); }
.menu a.jk-btn-primario { color: var(--jk-negro); }
.menu .salir { color: #fff; border-color: #4a505b; }

.carrito b { margin-left: 6px; padding: 1px 8px; border-radius: 999px; background: var(--jk-amarillo); color: var(--jk-negro); font-size: 12.5px; }
.burger { display: none; background: none; border: 1px solid #4a505b; color: #fff; border-radius: 8px; font-size: 22px; padding: 4px 12px; cursor: pointer; }

.pie { background: var(--jk-negro); color: #c9ccd3; padding: 22px 0; font-size: 14px; margin-top: 40px; }
.pie strong { color: #fff; }

.whatsapp {
    position: fixed; right: 18px; bottom: 18px; z-index: 50;
    display: inline-flex; align-items: center; gap: 8px; padding: 12px 18px;
    background: #25d366; color: #0b2e18; border-radius: 999px; font-weight: 700; text-decoration: none;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.28);
}
.whatsapp:hover { background: #3ee079; }

@media (max-width: 820px) {
    .burger { display: block; }
    .menu {
        display: none; position: absolute; left: 0; right: 0; top: 100%;
        flex-direction: column; align-items: stretch; gap: 0; padding: 8px 20px 16px; background: var(--jk-negro);
        border-bottom: 4px solid var(--jk-amarillo);
    }
    .menu.abierto { display: flex; }
    .menu a, .menu .salir { padding: 12px 0; border-bottom: 1px solid #2c313a; }
    .menu a.jk-btn { margin-top: 10px; border-bottom: 0; }
    .whatsapp span { display: none; }
    .whatsapp { padding: 14px; }
}
</style>
