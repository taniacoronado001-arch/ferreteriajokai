<script setup>
import { Link } from '@inertiajs/vue3';
import Logo from '../Components/Jokai/Logo.vue';
import Alerta from '../Components/Jokai/Alerta.vue';
</script>

<template>
    <div class="acceso">
        <aside class="marca">
            <Link href="/" aria-label="Ir al inicio de Ferretería Jokai">
                <Logo :ancho="270" />
            </Link>
            <p class="lema">Todo para su obra, hogar e industria en Casanare.</p>
            <ul class="puntos">
                <li>Consulte precios y productos</li>
                <li>Solicite su cotización en línea</li>
                <li>Escríbanos por WhatsApp</li>
            </ul>
        </aside>

        <main class="panel">
            <div class="caja">
                <Alerta />
                <slot />
            </div>
        </main>
    </div>
</template>

<style scoped>
.acceso {
    display: grid;
    grid-template-columns: minmax(300px, 42%) 1fr;
    min-height: 100vh;
}

.marca {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 20px;
    padding: 40px;
    background: radial-gradient(circle at 30% 20%, #2c313a 0%, var(--jk-negro) 62%);
    color: #fff;
    border-right: 6px solid var(--jk-amarillo);
}

.lema { margin: 0; font-size: 20px; line-height: 1.35; font-weight: 600; max-width: 22ch; }
.puntos { margin: 0; padding: 0; list-style: none; color: #c9ccd3; display: grid; gap: 8px; }
.puntos li::before { content: '▸ '; color: var(--jk-amarillo); }

.panel { display: grid; place-items: center; padding: 32px 20px; background: var(--jk-fondo); }
.caja {
    width: 100%;
    max-width: 480px;
    padding: 30px;
    background: #fff;
    border: 1px solid var(--jk-borde);
    border-radius: 14px;
    box-shadow: 0 10px 30px rgba(18, 20, 23, 0.08);
}

@media (max-width: 860px) {
    .acceso { grid-template-columns: 1fr; }
    .marca { padding: 24px 20px; border-right: 0; border-bottom: 6px solid var(--jk-amarillo); }
    .lema, .puntos { display: none; }
    .marca :deep(.jk-logo) { width: 150px; margin: 0 auto; }
}
</style>