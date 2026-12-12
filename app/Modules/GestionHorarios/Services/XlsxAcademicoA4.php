<?php

namespace App\Modules\GestionHorarios\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class XlsxAcademicoA4
{
    public function generar(array $grupos, array $datos): string
    {
        $libro = new Spreadsheet;
        $libro->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        try {
            foreach ($grupos as $i => $g) {
                $ws = $i === 0 ? $libro->getActiveSheet() : $libro->createSheet();
                $sede = ['TRUJILLO'=>'Trujillo','VALLE_JEQUETEPEQUE'=>'Valle Jequetepeque'][$g['sede'] ?? ''] ?? '';
                $titulo = ($g['alcance'] ?? '') ?: 'Ciclo '.$g['ciclo'].' - '.$g['seccion'];
                $nombre = str_replace(['\\', '/', '*', '?', ':', '[', ']'], '-', $titulo.($sede ? ' '.$sede : ''));
                $nombre = mb_substr($nombre, 0, 26);
                if ($libro->getSheetByName($nombre) && $libro->getSheetByName($nombre) !== $ws) $nombre .= '-'.($i+1);
                $ws->setTitle($nombre)->setShowGridLines(false);
                $col = fn (int $c) => Coordinate::stringFromColumnIndex($c);
                $pintar = function (int $c1, int $r1, int $c2, int $r2, string $texto, string $fondo='FFFFFF', bool $bold=false, int $fs=10, bool $center=true, bool $border=true) use ($ws,$col): void {
                    $a=$col($c1).$r1; $b=$col($c2).$r2; $range=$a.':'.$b;
                    if ($a!==$b) $ws->mergeCells($range);
                    $ws->getCell($a)->setValueExplicit($texto,DataType::TYPE_STRING);
                    $style=$ws->getStyle($range);
                    $style->getFont()->setSize($fs)->setBold($bold)->getColor()->setRGB('172033');
                    $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($fondo);
                    $style->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER)->setHorizontal($center?Alignment::HORIZONTAL_CENTER:Alignment::HORIZONTAL_LEFT);
                    if ($border) $style->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('9CA3AF');
                };
                $dias=DistribucionHoraria::DIAS;
                $eventos=$g['sesiones'];
                // Un carril por ocupación simultánea; nunca se sobrescriben subgrupos.
                $rangos=[]; $columna=2; $items=[];
                foreach ($dias as $dia) {
                    $ses=array_values(array_filter($eventos,fn($s)=>$s['dia']===$dia));
                    usort($ses,fn($a,$b)=>[$a['inicio'],$a['fin'],$a['id']]<=>[$b['inicio'],$b['fin'],$b['id']]);
                    $finCarril=[];
                    foreach ($ses as $s) {
                        $lane=0; while(isset($finCarril[$lane]) && $finCarril[$lane]>$s['inicio']) $lane++;
                        $finCarril[$lane]=$s['fin']; $items[]=['s'=>$s,'c'=>$columna+$lane];
                    }
                    $n=max(1,count($finCarril)); $rangos[$dia]=[$columna,$columna+$n-1];
                    for($k=0;$k<$n;$k++) $ws->getColumnDimension($col($columna+$k))->setWidth(24);
                    $columna+=$n;
                }
                $last=$columna-1; $ultima=$col($last); $ws->getColumnDimension('A')->setWidth(19);
                $periodo=(string)($datos['periodoSeleccionado']->codigo??'');
                foreach (['UNIVERSIDAD NACIONAL DE TRUJILLO',(string)$g['facultad'],(string)$g['escuela'],'SEMESTRE: '.$periodo.'   |   '.mb_strtoupper($titulo).($sede?'   |   SEDE: '.mb_strtoupper($sede):'')] as $j=>$text) {
                    $pintar(1,$j+1,$last,$j+1,$text,'FFFFFF',true,$j===0?14:11,true,false);
                    $ws->getRowDimension($j+1)->setRowHeight($j===0?25:20);
                }
                // Relación superior de asignaturas, como el formato de la Escuela.
                $catalogo=[];
                foreach ($eventos as $s) {
                    $key=json_encode([$s['codigo'],$s['curso'],$s['docente']],JSON_THROW_ON_ERROR);
                    $catalogo[$key]=$s;
                }
                uasort($catalogo,fn($a,$b)=>[$a['codigo'],$a['docente']]<=>[$b['codigo'],$b['docente']]);
                $r=6; $medio=(int)floor(($last+2)/2);
                $pintar(1,$r,1,$r,'Código','FFF2CC',true);
                $pintar(2,$r,$medio,$r,'Asignatura','FFF2CC',true);
                $pintar($medio+1,$r,$last,$r,'Docente','FFF2CC',true);
                $ws->getRowDimension($r++)->setRowHeight(22);
                foreach ($catalogo as $s) {
                    $pintar(1,$r,1,$r,$s['codigo'],$s['color'],true);
                    $pintar(2,$r,$medio,$r,$s['curso'],'FFFFFF',false,10,false);
                    $pintar($medio+1,$r,$last,$r,$s['docente'],'FFFFFF',false,10,false);
                    $ws->getRowDimension($r++)->setRowHeight(max(22, 14*(int)ceil(max(mb_strlen($s['curso']),mb_strlen($s['docente']))/45)));
                }
                $cab=$r+1;
                $pintar(1,$cab,1,$cab,'HORA','FFF2CC',true);
                foreach($rangos as $dia=>[$a,$b]) $pintar($a,$cab,$b,$cab,strtr($dia,['MIERCOLES'=>'MIÉRCOLES','SABADO'=>'SÁBADO']),'FFF2CC',true);
                $ws->getRowDimension($cab)->setRowHeight(23);
                // Las horas del modelo son enteras. Para publicaciones antiguas se
                // añaden únicamente los límites reales de sesión, sin redondearlas.
                $desde=min(420,(int)$g['desde']); $hasta=max(1200,(int)$g['hasta']);
                $bloques = ($datos['bloquesPeriodo'] ?? collect())->all();
                $historico = (bool) array_filter($eventos, fn ($s) => $s['inicio'] % 60 || $s['fin'] % 60);
                $cortes = $historico ? [$desde, $hasta] : range($desde,$hasta,60);
                if ($historico) {
                    foreach ($bloques as $bloque) {
                        $cortes[] = DistribucionHoraria::minutos((string) $bloque->hora_inicio);
                        $cortes[] = DistribucionHoraria::minutos((string) $bloque->hora_fin);
                    }
                    if (!array_filter($eventos, fn ($s) => $s['inicio'] < 840 && $s['fin'] > 780)) {
                        $cortes[] = 780; $cortes[] = 840;
                    }
                }
                foreach($eventos as $s){$cortes[]=$s['inicio'];$cortes[]=$s['fin'];}
                $cortes=array_values(array_unique($cortes)); sort($cortes,SORT_NUMERIC);
                $filas=[]; $hora=fn($m)=>sprintf('%02d:%02d',intdiv($m,60),$m%60);
                $filasAcademicas = array_column(DistribucionHoraria::filasAcademicas($g, $bloques), null, 'inicio');
                $recesoLibre = (bool) ($filasAcademicas[780]['receso'] ?? false);
                for($k=0;$k<count($cortes)-1;$k++) {
                    $a=$cortes[$k];$b=$cortes[$k+1];$f=$cab+1+$k;$filas[$a]=$f;
                    $rec=$recesoLibre && $a>=780 && $b<=840;
                    $pintar(1,$f,1,$f,$hora($a).'–'.$hora($b),$rec?'E5E7EB':'F3F4F6',true,9);
                    if($rec) $pintar(2,$f,$last,$f,'RECESO','E5E7EB',true,9);
                    else foreach($rangos as [$x,$y]) $ws->getStyle($col($x).$f.':'.$col($y).$f)->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('9CA3AF');
                    $ws->getRowDimension($f)->setRowHeight(max(12,($b-$a)*0.42));
                }
                $fin=$cab+count($cortes)-1; $filas[end($cortes)]=$fin+1;
                foreach($items as $item){
                    $s=$item['s'];$c=$item['c'];$a=$filas[$s['inicio']];$b=$filas[$s['fin']]-1;
                    $tipo=['Teoría'=>'T','Práctica'=>'P','Laboratorio'=>'LAB'][$s['tipo']]??$s['tipo'];
                    $texto=($s['codigo']!==''?$s['codigo']:$s['curso']).' · '.$tipo.($s['grupo']!==''?' '.$s['grupo']:'')."\n".$s['ambiente'];
                    if(($g['alcance']??'')!=='') $texto.="\n".$s['alcance_sesion'];
                    $texto.="\n".$s['docente'];
                    if ($s['inicio']%60 || $s['fin']%60) $texto.="\n".$s['horario'];
                    $pintar($c,$a,$c,$b,$texto,$s['color'],true,9);
                    $total=0;for($f=$a;$f<=$b;$f++) $total+=$ws->getRowDimension($f)->getRowHeight();
                    $needed=12*array_sum(array_map(fn($line)=>max(1,(int)ceil(mb_strlen($line)/25)),explode("\n",$texto)))+5;
                    if($total<$needed) $ws->getRowDimension($a)->setRowHeight($ws->getRowDimension($a)->getRowHeight()+$needed-$total);
                }
                $ws->freezePane('B'.($cab+1));
                $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToPage(true)->setFitToWidth(1)->setFitToHeight(1)->setPrintArea('A1:'.$ultima.$fin);
                $ws->getPageMargins()->setLeft(.2)->setRight(.2)->setTop(.25)->setBottom(.25);
                $ws->getHeaderFooter()->setOddFooter('&RPágina &P de &N');
            }
            ob_start();
            try { (new Xlsx($libro))->save('php://output'); return (string)ob_get_clean(); }
            catch (\Throwable $e) { ob_end_clean(); throw $e; }
        } finally { $libro->disconnectWorksheets(); }
    }
}
