<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import Logo from '../Components/Jokai/Logo.vue';
import Alerta from '../Components/Jokai/Alerta.vue';

defineProps({
    titulo: { type: String, default: 'Panel' },
});

const page = usePage();
const usuario = computed(() => page.props.auth.usuario);
const menuAbierto = ref(false);

// El menú cambia según el rol: cada persona solo ve lo que puede usar.
const enlaces = computed(() => {
    const u = usuario.value;

    return [
        { nombre: 'Panel', href: '/panel', visible: true },
        { nombre: 'Cotizaciones', href: '/panel/cotizaciones', visible: u?.puede_cotizaciones },
        { nombre: 'Pedidos', href: '/panel/pedidos', visible: u?.puede_pedidos },
        { nombre: 'Productos', href: '/panel/productos', visible: u?.es_administrador },
        { nombre: 'Categorías', href: '/panel/categorias', visible: u?.es_administrador },
        { nombre: 'Inventario', href: '/panel/inventario', visible: u?.puede_inventario },
        { nombre: 'Usuarios', href: '/panel/usuarios', visible: u?.puede_gestionar_usuarios },
        { nombre: 'Sucursales', href: '/panel/sucursales', visible: u?.es_administrador },
        { nombre: 'Auditoría', href: '/panel/auditoria', visible: u?.es_administrador },
    ].filter((e) => e.visible);
});

// Módulos que se construyen en las siguientes partes del manual.
const proximos = ['Promociones'];

const activo = (href) => (href === '/panel' ? page.url === '/panel' : page.url.startsWith(href));
</script>

<template>
    <div class="app">
        <aside class="lateral" :class="{ abierto: menuAbierto }">
            <Link href="/panel" class="logo" aria-label="Ir al panel">
                <Logo :ancho="150" />
            </Link>

            <nav aria-label="Menú del panel" @click="menuAbierto = false">
                <Link
                    v-for="e in enlaces"
                    :key="e.href"
                    :href="e.href"
                    class="enlace"
                    :class="{ activo: activo(e.href) }"
                >
                    {{ e.nombre }}
                </Link>

                <p class="grupo">Próximamente</p>
                <span v-for="p in proximos" :key="p" class="enlace pronto">{{ p }}</span>

                <p class="grupo">Mi sesión</p>
                <Link href="/mi-cuenta" class="enlace" :class="{ activo: activo('/mi-cuenta') }">Mi cuenta</Link>
                <Link href="/" class="enlace">Ver el sitio</Link>
            </nav>
        </aside>

        <div class="contenido">
            <header class="barra">
                <button class="burger" type="button" aria-label="Abrir menú" @click="menuAbierto = !menuAbierto">☰</button>
                <h1>{{ titulo }}</h1>

                <div class="persona">
                    <span class="quien">
                        <strong>{{ usuario?.nombre_usuario }}</strong>
                        <small>{{ usuario?.rol }}</small>
                    </span>
                    <Link href="/cerrar-sesion" method="post" as="button" class="jk-btn jk-btn-sm jk-btn-borde">
                        Cerrar sesión
                    </Link>
                </div>
            </header>

            <main class="cuerpo">
                <Alerta />
                <slot />
            </main>
        </div>
    </div>
</template>

<style scoped>
.app { display: grid; grid-template-columns: 250px minmax(0, 1fr); min-height: 100vh; background: var(--jk-fondo); }

.lateral {
    position: sticky; top: 0; height: 100vh; overflow-y: auto;
    display: flex; flex-direction: column; gap: 14px; padding: 18px 12px;
    background: var(--jk-negro); color: #fff; border-right: 4px solid var(--jk-amarillo);
}
.logo { display: block; padding: 0 22px 12px; border-bottom: 1px solid #2c313a; }

nav { display: flex; flex-direction: column; gap: 2px; }
.enlace { display: block; padding: 9px 12px; border-radius: 6px; color: #d7dae1; text-decoration: none; font-size: 14.5px; }
.enlace:hover { background: #20252c; color: #fff; }
.enlace.activo { background: var(--jk-amarillo); color: var(--jk-negro); font-weight: 700; }
.enlace.pronto { color: #6f7683; cursor: default; display: flex; justify-content: space-between; }
.enlace.pronto::after { content: 'pronto'; font-size: 11px; border: 1px solid #3a404a; border-radius: 999px; padding: 1px 8px; }
.grupo { margin: 16px 12px 4px; font-size: 11.5px; letter-spacing: 0.1em; text-transform: uppercase; color: #8c93a3; }

.contenido { min-width: 0; }
.barra { display: flex; align-items: center; gap: 12px; padding: 12px 28px; background: #fff; border-bottom: 1px solid var(--jk-borde); }
.barra h1 { margin: 0; font-size: 20px; flex: 1; }
.persona { display: flex; align-items: center; gap: 14px; }
.quien { display: flex; flex-direction: column; text-align: right; line-height: 1.2; font-size: 14px; }
.quien small { color: var(--jk-gris); }
.burger { display: none; border: 1px solid var(--jk-borde); background: #fff; border-radius: 6px; font-size: 18px; padding: 6px 10px; cursor: pointer; }

.cuerpo { padding: 24px 28px 56px; }

@media (max-width: 900px) {
    .app { display: block; }
    .lateral { position: fixed; inset: 0 auto 0 0; width: min(82vw, 280px); z-index: 70; transform: translateX(-105%); transition: transform 0.2s; }
    .lateral.abierto { transform: none; }
    .burger { display: block; }
    .barra, .cuerpo { padding-left: 16px; padding-right: 16px; }
    .quien { display: none; }
}
</style>
