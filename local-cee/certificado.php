<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Certificado de participación en PDF (BPMN 3): para el estudiante que tiene nota en todas
 * las actividades del curso y no alcanzó la nota mínima aprobatoria.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// En local el plugin es un enlace (junction) y __DIR__ apunta a local-cee/, fuera de Moodle.
require_once(dirname($_SERVER['SCRIPT_FILENAME'], 3) . '/config.php');
require_once($CFG->libdir . '/pdflib.php');

$id = required_param('id', PARAM_INT);
$curso = get_course($id);
require_login($curso);

// Se vuelve a evaluar por si cambió alguna nota después de la última calificación.
if (\local_cee\observer::resultado($curso->id, $USER->id) !== 'participacion') {
    throw new moodle_exception('sincertificado', 'local_cee', course_get_url($curso));
}

$nombre = fullname($USER);
$nombrecurso = format_string($curso->fullname, true, ['context' => context_course::instance($curso->id)]);
$fecha = userdate(time(), get_string('strftimedate', 'langconfig'));

$pdf = new pdf('L', 'mm', 'A4');
$pdf->SetTitle(get_string('certificado', 'local_cee'));
$pdf->SetAuthor(get_string('cee', 'local_cee'));
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(25, 25, 25);
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();

// Marco con el color institucional (#8c1028).
$pdf->SetDrawColor(140, 16, 40);
$pdf->SetLineWidth(1.2);
$pdf->Rect(12, 12, 273, 186);
$pdf->SetLineWidth(0.3);
$pdf->Rect(16, 16, 265, 178);

$logo = $CFG->dirroot . '/theme/cee/pix/logo.png';
if (file_exists($logo)) {
    $pdf->Image($logo, 123.5, 26, 50, 0, 'PNG');
}

$pdf->SetTextColor(140, 16, 40);
$pdf->SetFont('helvetica', 'B', 28);
$pdf->SetXY(25, 70);
$pdf->Cell(247, 14, get_string('certificado_titulo', 'local_cee'), 0, 1, 'C');

$pdf->SetTextColor(40, 40, 40);
$pdf->SetFont('helvetica', '', 14);
$pdf->SetXY(25, 92);
$pdf->Cell(247, 8, get_string('certificado_otorgado', 'local_cee'), 0, 1, 'C');

$pdf->SetFont('helvetica', 'B', 22);
$pdf->SetXY(25, 104);
$pdf->Cell(247, 12, $nombre, 0, 1, 'C');

$pdf->SetFont('helvetica', '', 14);
$pdf->SetXY(40, 122);
$pdf->MultiCell(217, 8, get_string('certificado_texto', 'local_cee', $nombrecurso), 0, 'C');

$pdf->SetFont('helvetica', '', 11);
$pdf->SetXY(25, 165);
$pdf->Cell(247, 6, get_string('certificado_fecha', 'local_cee', $fecha), 0, 1, 'C');
$pdf->SetXY(25, 172);
$pdf->Cell(247, 6, get_string('cee', 'local_cee'), 0, 1, 'C');

$archivo = clean_filename(get_string('certificado', 'local_cee') . ' - ' . $curso->shortname . '.pdf');
$pdf->Output($archivo, 'D');
