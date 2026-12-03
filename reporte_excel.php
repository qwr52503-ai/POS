<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/conexion.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$tipo = $_GET['tipo'] ?? 'usuarios';
$fechaInicio = $_GET['fechaInicio'] ?? '';
$fechaFin = $_GET['fechaFin'] ?? '';

$obj = new OperacionesBd();
// Obligar sesión activa con rol Administrador; si no cumple redirige al login
$obj->exigirRol(['Administrador'], false);
session_write_close();

$tipos = "";
$parametros = [];

switch ($tipo) {
    case 'usuarios':
        $titulo = "Reporte de Usuarios";
        $sql = "SELECT id, rol, CONCAT(nombre, ' ', ap, ' ', am) as nom_completo, sexo, correo FROM usuarios";
        $headers = ["ID", "Rol", "Nombre Completo", "Sexo", "Correo"];
        $columnas = ["id", "rol", "nom_completo", "sexo", "correo"];
        break;

    case 'productos':
        $titulo = "Reporte de Productos";
        $filtro = $obj->construirFiltroFechas("caducidad", $fechaInicio, $fechaFin, "WHERE");
        $sql = "SELECT id, categoria, barra, articulo, precio, marca, existencia, caducidad FROM articulos" . $filtro["sql"];
        $tipos = $filtro["tipos"];
        $parametros = $filtro["parametros"];
        $headers = ["ID", "Categoría", "Código de Barra", "Artículo", "Precio", "Marca", "Stock", "Caducidad"];
        $columnas = ["id", "categoria", "barra", "articulo", "precio", "marca", "existencia", "caducidad"];
        break;

    case 'ventas':
        $titulo = "Reporte de Ventas (Finalizadas)";
        $qVentas = $obj->consultaVentasFinalizadas($fechaInicio, $fechaFin);
        $sql = $qVentas["sql"];
        $tipos = $qVentas["tipos"];
        $parametros = $qVentas["parametros"];
        $headers = ["Folio Venta", "Total", "Método de Pago", "Fecha de Registro", "Cliente"];
        $columnas = ["id", "total", "metodopago", "fecharegistro", "cliente"];
        break;

    case 'devoluciones':
        $titulo = "Reporte de Devoluciones (Finalizadas)";
        $filtro = $obj->construirFiltroFechas("DATE(d.fecharegistro)", $fechaInicio, $fechaFin, "AND");
        $sql = "SELECT d.iddevolucion, d.cantidad, d.motivo, 
                       CASE 
                           WHEN d.estado = 'Aprobado' THEN 'Finalizado' 
                           ELSE d.estado 
                       END as estado, 
                       d.fecharegistro, 
                       a.articulo, a.barra, 
                       CONCAT(u.nombre, ' ', u.ap) as usuario,
                       dv.id_venta as folio_venta
                FROM devolucion d
                LEFT JOIN articulos a ON d.id_articulo = a.id
                LEFT JOIN usuarios u ON d.id_usuario = u.id
                LEFT JOIN descripcionventa dv ON d.id_detalle = dv.id
                WHERE (d.estado = 'Aprobado' OR d.estado = 'Finalizado')
                  AND (d.tipo = 'devolucion' OR d.tipo IS NULL)" . $filtro["sql"] . " ORDER BY d.iddevolucion DESC";
        $tipos = $filtro["tipos"];
        $parametros = $filtro["parametros"];
        $headers = ["ID Devolución", "Folio Venta", "Artículo", "Código Barra", "Cantidad", "Motivo", "Estado", "Fecha Registro", "Atendido Por"];
        $columnas = ["iddevolucion", "folio_venta", "articulo", "barra", "cantidad", "motivo", "estado", "fecharegistro", "usuario"];
        break;

    case 'garantias':
        $titulo = "Reporte de Garantías (Finalizadas)";
        $filtro = $obj->construirFiltroFechas("DATE(d.fecharegistro)", $fechaInicio, $fechaFin, "AND");
        $sql = "SELECT d.iddevolucion, d.cantidad, d.motivo, 
                       CASE 
                           WHEN d.tipo = 'cambio' THEN 'Cambio de Producto'
                           ELSE 'Devolución por Garantía'
                       END as tipo,
                       IFNULL(d.diferencia, 0.00) as diferencia,
                       CASE 
                           WHEN d.estado = 'Aprobado' THEN 'Finalizado' 
                           ELSE d.estado 
                       END as estado, 
                       d.fecharegistro, 
                       a.articulo, 
                       IFNULL(an.articulo, 'Reembolso/Devolución') as articulo_nuevo,
                       CONCAT(u.nombre, ' ', u.ap) as usuario,
                       dv.id_venta as folio_venta
                FROM devolucion d
                LEFT JOIN articulos a ON d.id_articulo = a.id
                LEFT JOIN articulos an ON d.id_articulo_nuevo = an.id
                LEFT JOIN usuarios u ON d.id_usuario = u.id
                LEFT JOIN descripcionventa dv ON d.id_detalle = dv.id
                WHERE (d.estado = 'Aprobado' OR d.estado = 'Finalizado')
                  AND d.tipo IN ('cambio', 'garantia', 'garantia_validada')" . $filtro["sql"] . " ORDER BY d.iddevolucion DESC";
        $tipos = $filtro["tipos"];
        $parametros = $filtro["parametros"];
        $headers = ["ID Devolución", "Folio Venta", "Tipo Trámite", "Artículo Original", "Cambio / Reemplazo", "Diferencia ($)", "Motivo Falla", "Estado", "Fecha Registro", "Cliente / Atendido"];
        $columnas = ["iddevolucion", "folio_venta", "tipo", "articulo", "articulo_nuevo", "diferencia", "motivo", "estado", "fecharegistro", "usuario"];
        break;

    default:
        die("Tipo de reporte no válido");
}

// Reutilizar exportardatos con consultas preparadas de conexion.php
$datos = $obj->exportardatos($sql, $tipos, $parametros);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle(substr($titulo, 0, 31));

// Título general
$totalCols = count($headers);
$endColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($totalCols);

$sheet->mergeCells("A1:{$endColLetter}1");
$sheet->setCellValue("A1", strtoupper($titulo));
$sheet->getStyle("A1")->getFont()->setBold(true)->setSize(16)->getColor()->setARGB('FFFFFFFF');
$sheet->getStyle("A1")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle("A1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2C3E50');
$sheet->getRowDimension(1)->setRowHeight(30);

// Subtítulo con fecha o periodo si aplica
$subInfo = "Fecha de generación: " . date('Y-m-d H:i:s');
if (!empty($fechaInicio) || !empty($fechaFin)) {
    $subInfo .= " | Periodo: " . ($fechaInicio ?: 'Inicio') . " al " . ($fechaFin ?: 'Hoy');
}
$sheet->mergeCells("A2:{$endColLetter}2");
$sheet->setCellValue("A2", $subInfo);
$sheet->getStyle("A2")->getFont()->setItalic(true)->setSize(11);
$sheet->getStyle("A2")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Encabezados
$headerRow = 4;
foreach ($headers as $index => $header) {
    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1);
    $sheet->setCellValue("{$colLetter}{$headerRow}", $header);
}

$headerStyleRange = "A{$headerRow}:{$endColLetter}{$headerRow}";
$sheet->getStyle($headerStyleRange)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
$sheet->getStyle($headerStyleRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF34495E');
$sheet->getStyle($headerStyleRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getRowDimension($headerRow)->setRowHeight(24);

// Datos
$currentRow = $headerRow + 1;
if (!empty($datos)) {
    foreach ($datos as $row) {
        foreach ($columnas as $colIdx => $colKey) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue("{$colLetter}{$currentRow}", $row[$colKey] ?? '');
        }
        $currentRow++;
    }
} else {
    $sheet->mergeCells("A{$currentRow}:{$endColLetter}{$currentRow}");
    $sheet->setCellValue("A{$currentRow}", "No se encontraron registros para los criterios seleccionados.");
    $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $currentRow++;
}

// Bordes para toda la tabla
$lastRow = $currentRow - 1;
$dataRange = "A{$headerRow}:{$endColLetter}{$lastRow}";
$sheet->getStyle($dataRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFBDC3C7');

// Sección de Ganancia por Mes en el reporte de ventas
if ($tipo === 'ventas') {
    $gananciasMes = $obj->obtenerGananciasPorMes($fechaInicio, $fechaFin);
    $gTitleRow = $lastRow + 3;

    $sheet->mergeCells("A{$gTitleRow}:D{$gTitleRow}");
    $sheet->setCellValue("A{$gTitleRow}", "GANANCIA POR MES (VENTAS VS COMPRAS)");
    $sheet->getStyle("A{$gTitleRow}")->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFFFFFFF');
    $sheet->getStyle("A{$gTitleRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("A{$gTitleRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF2C3E50');
    $sheet->getRowDimension($gTitleRow)->setRowHeight(26);

    $gHeaderRow = $gTitleRow + 1;
    $gHeaders = ["Mes", "Total Ventas ($)", "Total Compras ($)", "Ganancia ($)"];
    foreach ($gHeaders as $idx => $hText) {
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
        $sheet->setCellValue("{$colLetter}{$gHeaderRow}", $hText);
    }
    $sheet->getStyle("A{$gHeaderRow}:D{$gHeaderRow}")->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
    $sheet->getStyle("A{$gHeaderRow}:D{$gHeaderRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF34495E');
    $sheet->getStyle("A{$gHeaderRow}:D{$gHeaderRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getRowDimension($gHeaderRow)->setRowHeight(22);

    $gRow = $gHeaderRow + 1;
    if (!empty($gananciasMes)) {
        $sumaVentas = 0;
        $sumaCompras = 0;
        $sumaGanancia = 0;

        foreach ($gananciasMes as $g) {
            $vTotal = (float)$g['total_ventas'];
            $cTotal = (float)$g['total_compras'];
            $gan = (float)$g['ganancia'];

            $sumaVentas += $vTotal;
            $sumaCompras += $cTotal;
            $sumaGanancia += $gan;

            $sheet->setCellValue("A{$gRow}", $g['mes_nombre']);
            $sheet->setCellValue("B{$gRow}", $vTotal);
            $sheet->setCellValue("C{$gRow}", $cTotal);
            $sheet->setCellValue("D{$gRow}", $gan);

            $sheet->getStyle("B{$gRow}:D{$gRow}")->getNumberFormat()->setFormatCode('$#,##0.00');
            $sheet->getStyle("D{$gRow}")->getFont()->setBold(true)->getColor()->setARGB($gan >= 0 ? 'FF198754' : 'FFDC3545');
            $gRow++;
        }

        // Fila de totales generales
        $sheet->setCellValue("A{$gRow}", "TOTAL GENERAL");
        $sheet->setCellValue("B{$gRow}", $sumaVentas);
        $sheet->setCellValue("C{$gRow}", $sumaCompras);
        $sheet->setCellValue("D{$gRow}", $sumaGanancia);
        $sheet->getStyle("A{$gRow}:D{$gRow}")->getFont()->setBold(true);
        $sheet->getStyle("A{$gRow}:D{$gRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFECF0F1');
        $sheet->getStyle("B{$gRow}:D{$gRow}")->getNumberFormat()->setFormatCode('$#,##0.00');
        $sheet->getStyle("D{$gRow}")->getFont()->getColor()->setARGB($sumaGanancia >= 0 ? 'FF198754' : 'FFDC3545');
        $gRow++;
    } else {
        $sheet->mergeCells("A{$gRow}:D{$gRow}");
        $sheet->setCellValue("A{$gRow}", "No hay registros de ventas ni compras para calcular ganancias.");
        $sheet->getStyle("A{$gRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $gRow++;
    }

    $gLastRow = $gRow - 1;
    $sheet->getStyle("A{$gHeaderRow}:D{$gLastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFBDC3C7');
}

// Autoajustar ancho de columnas
for ($i = 1; $i <= $totalCols; $i++) {
    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
    $sheet->getColumnDimension($colLetter)->setAutoSize(true);
}

// Enviar cabeceras HTTP para descarga
$nombreArchivo = "Reporte_" . ucfirst($tipo) . "_" . date('Ymd_His') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>
