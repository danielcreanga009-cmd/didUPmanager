<?php

namespace App\Http\Controllers;

use App\Models\Materia;
use App\Models\Voto;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class VotiController extends Controller
{
    public function voti()
    {
        $materie = Materia::where('user_id', auth()->id())->get();

        return view('voti', compact('materie'));
    }

    public function getVoti(Request $request)
    {
        $periodo = $this->getPeriodo($request);
        $query = Voto::with('materia')
            ->where('user_id', auth()->id())
            ->whereHas('materia', fn ($query) => $query->where('user_id', auth()->id()));
        $this->applicaFiltroPeriodo($query, $periodo);

        $voti = $query->orderBy('data', 'desc')->get();

        return response()->json($voti);
    }

    public function getVotiMateria(Request $request, Materia $materia)
    {
        abort_unless($materia->user_id !== null && (string) $materia->user_id === (string) auth()->id(), 404);
        $periodo = $this->getPeriodo($request);
        $query = Voto::where('user_id', auth()->id())->where('materia_id', $materia->id);
        $this->applicaFiltroPeriodo($query, $periodo);

        $voti = $query->orderBy('data', 'desc')->get();

        return response()->json($voti);
    }

    public function votiMateria(Materia $materia)
    {
        abort_unless($materia->user_id !== null && (string) $materia->user_id === (string) auth()->id(), 404);
        return view('votiMateria', compact('materia'));
    }

    public function esportaVotiMensili(Request $request)
    {
        $mese = $request->query('mese');

        if (! is_string($mese) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mese)) {
            abort(422, 'Mese non valido.');
        }

        [$anno, $numeroMese] = array_map('intval', explode('-', $mese));
        $voti = Voto::with('materia')
            ->where('user_id', auth()->id())
            ->whereHas('materia', fn ($query) => $query->where('user_id', auth()->id()))
            ->whereYear('data', $anno)
            ->whereMonth('data', $numeroMese)
            ->orderBy('data')
            ->get();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getDefaultStyle()->getFont()->setName('Aptos')->setSize(10);
        $foglio = $spreadsheet->getActiveSheet();
        $foglio->setTitle('Voti mensili');

        $nomeMese = Carbon::create($anno, $numeroMese)->locale('it')->translatedFormat('F Y');
        $foglio->setCellValue('A1', 'VOTI SCUOLA - '.mb_strtoupper($nomeMese));
        $foglio->setCellValue('H1', 'TABELLA VOTI');
        $foglio->fromArray(['DATA', 'MATERIA', 'VOTO', 'SIMBOLO', 'GETTONI', 'TOT GETTONI'], null, 'A3');
        $foglio->fromArray(['SIMBOLO', 'VOTO', 'GETTONI'], null, 'H3');

        $tabellaGettoni = $this->creaTabellaGettoni();
        $ultimaRigaTabellaGettoni = count($tabellaGettoni) + 4;

        $foglio->fromArray($tabellaGettoni, null, 'H5');
        $ultimaRiga = max(5, $voti->count() + 4);
        $foglio->setCellValue('F4', "=SUM(E5:E{$ultimaRiga})");

        foreach ($voti as $indice => $voto) {
            $riga = $indice + 5;
            $foglio->setCellValue("A{$riga}", $voto->data);
            $foglio->setCellValue("B{$riga}", $voto->materia->nome);
            $foglio->setCellValue("C{$riga}", (float) $voto->valore);
            $foglio->setCellValue("D{$riga}", "=IFERROR(INDEX(\$H\$5:\$H\${$ultimaRigaTabellaGettoni},MATCH(C{$riga},\$I\$5:\$I\${$ultimaRigaTabellaGettoni},0)),\"\")");
            $foglio->setCellValue("E{$riga}", "=IFERROR(VLOOKUP(C{$riga},\$I\$5:\$J\${$ultimaRigaTabellaGettoni},2,FALSE),0)");
        }

        $this->applicaStileEsportazione($foglio, $ultimaRiga, $ultimaRigaTabellaGettoni);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, "voti-{$mese}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function creaTabellaGettoni(): array
    {
        return [
            ['3', 3, -8],
            ['3+', 3.15, -8],
            ['3+', 3.25, -8],
            ['3,5', 3.5, -8],
            ['4-', 3.75, -7],
            ['4-', 3.85, -7],
            ['4', 4, -7],
            ['4+', 4.15, -7],
            ['4+', 4.25, -7],
            ['4,5', 4.5, -7],
            ['5-', 4.75, -6],
            ['5-', 4.85, -6],
            ['5', 5, -6],
            ['5+', 5.15, -6],
            ['5+', 5.25, -6],
            ['5,5', 5.5, -5],
            ['6-', 5.75, -4],
            ['6-', 5.85, -4],
            ['6', 6, -4],
            ['6+', 6.15, -4],
            ['6+', 6.25, -4],
            ['6,5', 6.5, -3],
            ['7-', 6.75, 0],
            ['7-', 6.85, 0],
            ['7', 7, 0],
            ['7+', 7.15, 0],
            ['7+', 7.25, 0],
            ['7,5', 7.5, 2],
            ['8-', 7.75, 4],
            ['8-', 7.85, 4],
            ['8', 8, 4],
            ['8+', 8.15, 4],
            ['8+', 8.25, 4],
            ['8,5', 8.5, 5],
            ['9-', 8.75, 6],
            ['9-', 8.85, 6],
            ['9', 9, 6],
            ['9+', 9.15, 6],
            ['9+', 9.25, 6],
            ['9,5', 9.5, 7],
            ['10-', 9.75, 8],
            ['10-', 9.85, 8],
            ['10', 10, 8],
        ];
    }

    private function applicaStileEsportazione(
        Worksheet $foglio,
        int $ultimaRiga,
        int $ultimaRigaTabellaGettoni
    ): void {
        $bluScuro = '1E3A5F';
        $blu = '2563EB';
        $bluSecondario = '526B7D';
        $azzurroChiaro = 'EFF6FF';
        $grigioChiaro = 'F8FAFC';
        $bordoChiaro = 'DCE3EA';
        $formatoEuro = '€ #,##0.00;[Red]-€ #,##0.00;€ 0.00';

        $foglio->setShowGridlines(false);
        $foglio->getSheetView()->setZoomScale(90);
        $foglio->getTabColor()->setRGB($bluScuro);

        $foglio->getStyle('A1:F1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($bluScuro);
        $foglio->getStyle('H1:J1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($bluSecondario);
        $foglio->getStyle('A1:J1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB('FFFFFF');
        $foglio->getStyle('A1:J1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $foglio->getRowDimension(1)->setRowHeight(28);
        $foglio->getRowDimension(2)->setRowHeight(8);

        $foglio->getStyle('A3:F3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($blu);
        $foglio->getStyle('H3:J3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($bluSecondario);
        $foglio->getStyle('A3:F3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $foglio->getStyle('H3:J3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $foglio->getStyle('A3:F3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $foglio->getStyle('H3:J3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $foglio->getRowDimension(3)->setRowHeight(24);

        $foglio->getStyle('F4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        $foglio->getStyle('F4')->getFont()->setBold(true)->setSize(12)->getColor()->setRGB($bluScuro);
        $foglio->getStyle('F4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $foglio->getStyle('F4')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('93C5FD');
        $foglio->getRowDimension(4)->setRowHeight(24);

        $foglio->getStyle("A5:F{$ultimaRiga}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB($bordoChiaro);
        $foglio->getStyle("H5:J{$ultimaRigaTabellaGettoni}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB($bordoChiaro);

        for ($riga = 5; $riga <= $ultimaRiga; $riga++) {
            $foglio->getRowDimension($riga)->setRowHeight(20);

            if ($riga % 2 === 0) {
                $foglio->getStyle("A{$riga}:F{$riga}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($grigioChiaro);
            }
        }

        for ($riga = 5; $riga <= $ultimaRigaTabellaGettoni; $riga++) {
            $foglio->getRowDimension($riga)->setRowHeight(20);

            if ($riga % 2 === 0) {
                $foglio->getStyle("H{$riga}:J{$riga}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($grigioChiaro);
            }
        }

        $foglio->getStyle("D5:D{$ultimaRiga}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($azzurroChiaro);
        $foglio->getStyle("D5:D{$ultimaRiga}")->getFont()->setBold(true)->getColor()->setRGB($bluScuro);
        $foglio->getStyle("H5:H{$ultimaRigaTabellaGettoni}")->getFont()->setBold(true)->getColor()->setRGB($bluScuro);

        $foglio->getStyle("A3:J{$ultimaRigaTabellaGettoni}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $foglio->getStyle("A5:A{$ultimaRiga}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $foglio->getStyle("B5:B{$ultimaRiga}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $foglio->getStyle("C5:D{$ultimaRiga}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $foglio->getStyle("E5:F{$ultimaRiga}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $foglio->getStyle("H5:I{$ultimaRigaTabellaGettoni}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $foglio->getStyle("J5:J{$ultimaRigaTabellaGettoni}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $foglio->getStyle("C5:C{$ultimaRiga}")->getNumberFormat()->setFormatCode('0.##');
        $foglio->getStyle("I5:I{$ultimaRigaTabellaGettoni}")->getNumberFormat()->setFormatCode('0.##');
        $foglio->getStyle("E5:E{$ultimaRiga}")->getNumberFormat()->setFormatCode($formatoEuro);
        $foglio->getStyle('F4')->getNumberFormat()->setFormatCode($formatoEuro);
        $foglio->getStyle("J5:J{$ultimaRigaTabellaGettoni}")->getNumberFormat()->setFormatCode($formatoEuro);

        $this->applicaColoriGettoni($foglio, "E5:E{$ultimaRiga}");
        $this->applicaColoriGettoni($foglio, "J5:J{$ultimaRigaTabellaGettoni}");

        $foglio->getColumnDimension('A')->setWidth(14);
        $foglio->getColumnDimension('B')->setWidth(32);
        $foglio->getColumnDimension('C')->setWidth(10);
        $foglio->getColumnDimension('D')->setWidth(11);
        $foglio->getColumnDimension('E')->setWidth(14);
        $foglio->getColumnDimension('F')->setWidth(16);
        $foglio->getColumnDimension('G')->setWidth(3);
        $foglio->getColumnDimension('H')->setWidth(11);
        $foglio->getColumnDimension('I')->setWidth(10);
        $foglio->getColumnDimension('J')->setWidth(14);

        $foglio->freezePane('A4');
        $foglio->setAutoFilter("A3:F{$ultimaRiga}");
        $foglio->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(1, 3)
            ->setPrintArea("A1:J{$ultimaRigaTabellaGettoni}");
        $foglio->getPageMargins()->setTop(0.25)->setRight(0.25)->setBottom(0.25)->setLeft(0.25);
    }

    private function applicaColoriGettoni(Worksheet $foglio, string $intervallo): void
    {
        $positivo = new Conditional;
        $positivo->setConditionType(Conditional::CONDITION_CELLIS)
            ->setOperatorType(Conditional::OPERATOR_GREATERTHAN)
            ->addCondition('0');
        $positivo->getStyle()->getFont()->getColor()->setRGB('15803D');

        $negativo = new Conditional;
        $negativo->setConditionType(Conditional::CONDITION_CELLIS)
            ->setOperatorType(Conditional::OPERATOR_LESSTHAN)
            ->addCondition('0');
        $negativo->getStyle()->getFont()->getColor()->setRGB('B91C1C');

        $foglio->getStyle($intervallo)->setConditionalStyles([$positivo, $negativo]);
    }

    private function getPeriodo(Request $request): string
    {
        $periodoPredefinito = now()->lt('2027-02-01') ? 'primo' : 'secondo';
        $periodo = $request->query('periodo', $periodoPredefinito);

        if (! in_array($periodo, ['primo', 'secondo', 'intero'], true)) {
            abort(response()->json(['message' => 'Periodo non valido.'], 422));
        }

        return $periodo;
    }

    private function applicaFiltroPeriodo($query, string $periodo): void
    {
        if ($periodo === 'primo') {
            $query->whereDate('data', '<', '2027-02-01');
        }

        if ($periodo === 'secondo') {
            $query->whereDate('data', '>=', '2027-02-01');
        }
    }
}
