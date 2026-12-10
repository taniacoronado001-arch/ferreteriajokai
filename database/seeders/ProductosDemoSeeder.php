<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductosDemoSeeder extends Seeder
{
    /**
     * Productos de ejemplo para ver el catálogo y el dashboard funcionando.
     * Los precios son inventados: no corresponden a Jokai.
     */
    public function run(): void
    {
        $ahora = now();
        $idSucursal = DB::table('sucursales')->where('nombre_sucursal', 'Sucursal Principal Yopal')->value('id_sucursal');

        // codigo, nombre, categoría, marca, unidad, precio, stock, stock mínimo, destacado
        $productos = [
            ['HER-001', 'Martillo de uña 16 oz', 'Herramientas manuales', 'Truper', 'Unidad', 32000, 25, 5, true],
            ['HER-002', 'Destornillador de pala 1/4 x 4 pulgadas', 'Herramientas manuales', 'Stanley', 'Unidad', 8500, 40, 10, false],
            ['ELE-001', 'Taladro percutor 1/2 pulgada 600 W', 'Herramientas eléctricas', 'Truper', 'Unidad', 189000, 6, 2, true],
            ['PLO-001', 'Tubo PVC presión 1/2 pulgada x 6 m', 'Plomería', 'Pavco', 'Unidad', 18500, 60, 15, false],
            ['ELC-001', 'Cable THHN calibre 12 (por metro)', 'Electricidad', 'Sin marca', 'Metro', 3200, 450.5, 100, false],
            ['PIN-001', 'Pintura vinilo blanco tipo 1', 'Pinturas y acabados', 'Pintuco', 'Galón', 58000, 18, 6, true],
            ['CON-001', 'Cemento gris uso general 50 kg', 'Construcción y obra', 'Argos', 'Bolsa', 33000, 120, 40, true],
            ['TOR-001', 'Tornillo drywall 6 x 1 pulgada (por libra)', 'Tornillería y fijaciones', 'Sin marca', 'Libra', 7500, 80.25, 20, false],
        ];

        foreach ($productos as [$codigo, $nombre, $categoria, $marca, $unidad, $precio, $stock, $minimo, $destacado]) {
            DB::table('productos')->updateOrInsert(
                ['codigo_producto' => $codigo],
                [
                    'nombre_producto' => $nombre,
                    'precio_producto' => $precio,
                    'id_categoria' => DB::table('categorias')->where('nombre_categoria', $categoria)->value('id_categoria'),
                    'id_marca' => DB::table('marcas')->where('nombre_marca', $marca)->value('id_marca'),
                    'id_unidad_medida' => DB::table('unidades_medida')->where('nombre_unidad', $unidad)->value('id_unidad_medida'),
                    'destacado' => $destacado,
                    'estado' => 'Activo',
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]
            );

            $idProducto = DB::table('productos')->where('codigo_producto', $codigo)->value('id_producto');

            DB::table('inventarios')->updateOrInsert(
                ['id_producto' => $idProducto, 'id_sucursal' => $idSucursal],
                ['stock' => $stock, 'stock_minimo' => $minimo, 'created_at' => $ahora, 'updated_at' => $ahora]
            );
        }

        // Una promoción de ejemplo sobre el cemento y la pintura
        DB::table('promociones')->updateOrInsert(
            ['nombre_promocion' => 'Semana de la obra'],
            [
                'descripcion_promocion' => '10% de descuento en cemento y pintura.',
                'porcentaje_descuento' => 10,
                'fecha_inicio' => now()->toDateString(),
                'fecha_fin' => now()->addDays(30)->toDateString(),
                'estado' => 'Activo',
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]
        );

        $idPromocion = DB::table('promociones')->where('nombre_promocion', 'Semana de la obra')->value('id_promocion');

        foreach (['CON-001', 'PIN-001'] as $codigo) {
            DB::table('productos_promociones')->updateOrInsert(
                [
                    'id_producto' => DB::table('productos')->where('codigo_producto', $codigo)->value('id_producto'),
                    'id_promocion' => $idPromocion,
                ],
                ['created_at' => $ahora, 'updated_at' => $ahora]
            );
        }
    }
}