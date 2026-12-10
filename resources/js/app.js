import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

createInertiaApp({
    resolve: (name) => {
        const paginas = import.meta.glob('./Pages/**/*.vue', { eager: true });
        const pagina = paginas[`./Pages/${name}.vue`];

        if (!pagina) {
            throw new Error(`No se encontró la página de Inertia: ${name}`);
        }

        return pagina;
    },

    setup({ el, App, props, plugin }) {
        createApp({
            render: () => h(App, props),
        })
            .use(plugin)
            .mount(el);
    },
});