<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogosInicialesSeeder extends Seeder
{
    public function run(): void
    {
        $this->cargar('roles', 'nombre_rol', [
            ['nombre_rol' => 'Administrador', 'descripcion_rol' => 'Control total del sistema y de todas las sucursales.'],
            ['nombre_rol' => 'Administrador de Sucursal', 'descripcion_rol' => 'Gestiona inventario, personal y ventas de su sucursal.'],
            ['nombre_rol' => 'Vendedor', 'descripcion_rol' => 'Atiende cotizaciones y pedidos.'],
            ['nombre_rol' => 'Empleado', 'descripcion_rol' => 'Apoya la operación: bodega, despachos e inventario.'],
            ['nombre_rol' => 'Cliente', 'descripcion_rol' => 'Persona o empresa que cotiza y compra desde el sitio.'],
        ]);

        $this->cargar('tipos_usuario', 'nombre_tipo_usuario', [
            ['nombre_tipo_usuario' => 'Persona Natural'],
            ['nombre_tipo_usuario' => 'Empresa Pública'],
            ['nombre_tipo_usuario' => 'Empresa Privada'],
            ['nombre_tipo_usuario' => 'Empresa sin Ánimo de Lucro'],
        ]);

        $this->cargar('estados_cotizacion', 'nombre_estado_cotizacion', [
            ['nombre_estado_cotizacion' => 'Pendiente'],
            ['nombre_estado_cotizacion' => 'En revisión'],
            ['nombre_estado_cotizacion' => 'Cotizada'],
            ['nombre_estado_cotizacion' => 'Aceptada'],
            ['nombre_estado_cotizacion' => 'Rechazada'],
            ['nombre_estado_cotizacion' => 'Vencida'],
        ]);

        $this->cargar('tipos_pedido', 'nombre_tipo_pedido', [
            ['nombre_tipo_pedido' => 'Web'],
            ['nombre_tipo_pedido' => 'WhatsApp'],
            ['nombre_tipo_pedido' => 'Presencial'],
        ]);

        $this->cargar('estados_pedido', 'nombre_estado_pedido', [
            ['nombre_estado_pedido' => 'Pendiente'],
            ['nombre_estado_pedido' => 'Confirmado'],
            ['nombre_estado_pedido' => 'En preparación'],
            ['nombre_estado_pedido' => 'Despachado'],
            ['nombre_estado_pedido' => 'En camino'],
            ['nombre_estado_pedido' => 'Entregado'],
            ['nombre_estado_pedido' => 'Cancelado'],
        ]);

        $this->cargar('metodos_pago', 'nombre_metodo_pago', [
            ['nombre_metodo_pago' => 'Tarjeta débito'],
            ['nombre_metodo_pago' => 'Tarjeta crédito'],
            ['nombre_metodo_pago' => 'PSE'],
            ['nombre_metodo_pago' => 'Nequi'],
        ]);

        $this->cargar('unidades_medida', 'nombre_unidad', [
            ['nombre_unidad' => 'Unidad', 'abreviatura' => 'und', 'permite_decimales' => false],
            ['nombre_unidad' => 'Metro', 'abreviatura' => 'm', 'permite_decimales' => true],
            ['nombre_unidad' => 'Kilogramo', 'abreviatura' => 'kg', 'permite_decimales' => true],
            ['nombre_unidad' => 'Libra', 'abreviatura' => 'lb', 'permite_decimales' => true],
            ['nombre_unidad' => 'Litro', 'abreviatura' => 'L', 'permite_decimales' => true],
            ['nombre_unidad' => 'Galón', 'abreviatura' => 'gal', 'permite_decimales' => false],
            ['nombre_unidad' => 'Bolsa', 'abreviatura' => 'bls', 'permite_decimales' => false],
            ['nombre_unidad' => 'Caja', 'abreviatura' => 'cj', 'permite_decimales' => false],
            ['nombre_unidad' => 'Rollo', 'abreviatura' => 'rll', 'permite_decimales' => false],
            ['nombre_unidad' => 'Par', 'abreviatura' => 'par', 'permite_decimales' => false],
        ]);

        $this->cargar('categorias', 'nombre_categoria', [
            ['nombre_categoria' => 'Herramientas manuales'],
            ['nombre_categoria' => 'Herramientas eléctricas'],
            ['nombre_categoria' => 'Plomería'],
            ['nombre_categoria' => 'Electricidad'],
            ['nombre_categoria' => 'Pinturas y acabados'],
            ['nombre_categoria' => 'Construcción y obra'],
            ['nombre_categoria' => 'Tornillería y fijaciones'],
            ['nombre_categoria' => 'Cerrajería y seguridad'],
            ['nombre_categoria' => 'Seguridad industrial'],
            ['nombre_categoria' => 'Jardinería y riego'],
        ]);

        // Marcas de ejemplo
        $this->cargar('marcas', 'nombre_marca', [
            ['nombre_marca' => 'Truper'],
            ['nombre_marca' => 'Stanley'],
            ['nombre_marca' => 'Bosch'],
            ['nombre_marca' => 'DeWalt'],
            ['nombre_marca' => 'Makita'],
            ['nombre_marca' => 'Pavco'],
            ['nombre_marca' => 'Gerfor'],
            ['nombre_marca' => 'Pintuco'],
            ['nombre_marca' => 'Sika'],
            ['nombre_marca' => 'Argos'],
            ['nombre_marca' => 'Corona'],
            ['nombre_marca' => 'Grival'],
            ['nombre_marca' => 'Centelsa'],
            ['nombre_marca' => 'Sylvania'],
            ['nombre_marca' => 'Bellota'],
            ['nombre_marca' => 'Proalco'],
            ['nombre_marca' => 'Eternit'],
            ['nombre_marca' => 'Pedrollo'],
            ['nombre_marca' => 'Yale'],
            ['nombre_marca' => '3M'],
            ['nombre_marca' => 'Sin marca'],
        ]);
    }

    private function cargar(string $tabla, string $llave, array $filas): void
    {
        $ahora = now();

        foreach ($filas as $fila) {
            DB::table($tabla)->updateOrInsert(
                [$llave => $fila[$llave]],
                $fila + ['created_at' => $ahora, 'updated_at' => $ahora]
            );
        }
    }
}