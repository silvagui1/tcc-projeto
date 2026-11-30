<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Http\Response;
use RuntimeException;
use ZipArchive;

/**
 * Planilhas .xlsx das exportações (clientes, vendas, estoque).
 *
 * Antes eram CSV, mas CSV não guarda largura de coluna: o Excel abria tudo
 * na largura padrão e as datas apareciam como "#####". Aqui cada coluna sai
 * com a largura do maior conteúdo, o cabeçalho em negrito e congelado.
 *
 * Tipos de célula:
 *  - DateTimeInterface → data de verdade (dd/mm/aaaa), ordenável no Excel;
 *  - float → número com 2 casas (valores em R$), somável;
 *  - int → número inteiro;
 *  - o resto → texto. Texto vai como "inlineStr", então um nome como
 *    "=HYPERLINK(...)" nunca vira fórmula (sem CSV injection).
 */
class Planilha
{
    private const ESTILO_TEXTO = 0;

    private const ESTILO_DECIMAL = 1;

    private const ESTILO_DATA = 2;

    private const ESTILO_CABECALHO = 3;

    /**
     * @param  array<int, array<int, mixed>>  $linhas  a primeira é o cabeçalho
     */
    public static function resposta(array $linhas, string $nomeArquivo): Response
    {
        return response(self::gerar($linhas), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$nomeArquivo}\"",
        ]);
    }

    /**
     * @param  array<int, array<int, mixed>>  $linhas
     */
    public static function gerar(array $linhas): string
    {
        $arquivo = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();

        if ($zip->open($arquivo, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível gerar a planilha.');
        }

        $zip->addFromString('[Content_Types].xml', self::tiposConteudo());
        $zip->addFromString('_rels/.rels', self::relacoesRaiz());
        $zip->addFromString('xl/workbook.xml', self::pastaTrabalho());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::relacoesPasta());
        $zip->addFromString('xl/styles.xml', self::estilos());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::folha($linhas));
        $zip->close();

        $conteudo = file_get_contents($arquivo);
        @unlink($arquivo);

        return $conteudo;
    }

    /**
     * @param  array<int, array<int, mixed>>  $linhas
     */
    private static function folha(array $linhas): string
    {
        $larguras = [];
        $xmlLinhas = '';

        foreach (array_values($linhas) as $i => $linha) {
            $numeroLinha = $i + 1;
            $xmlLinhas .= "<row r=\"{$numeroLinha}\">";

            foreach (array_values($linha) as $c => $valor) {
                $referencia = self::coluna($c).$numeroLinha;
                [$xmlCelula, $tamanho] = self::celula($referencia, $valor, $i === 0);
                $xmlLinhas .= $xmlCelula;
                $larguras[$c] = max($larguras[$c] ?? 0, $tamanho);
            }

            $xmlLinhas .= '</row>';
        }

        $colunas = '';
        foreach ($larguras as $c => $tamanho) {
            $largura = min(max($tamanho + 2, 8), 60);
            $n = $c + 1;
            $colunas .= "<col min=\"{$n}\" max=\"{$n}\" width=\"{$largura}\" customWidth=\"1\"/>";
        }

        $congelar = count($linhas) > 1
            ? '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$congelar
            .($colunas !== '' ? "<cols>{$colunas}</cols>" : '')
            ."<sheetData>{$xmlLinhas}</sheetData>"
            .'</worksheet>';
    }

    /**
     * @return array{0: string, 1: int} XML da célula e quantos caracteres ela ocupa
     */
    private static function celula(string $referencia, mixed $valor, bool $cabecalho): array
    {
        if ($valor === null || $valor === '') {
            return ['', 0];
        }

        if ($valor instanceof DateTimeInterface) {
            // Datas no Excel são dias desde 30/12/1899.
            $dia = new \DateTimeImmutable($valor->format('Y-m-d'), new \DateTimeZone('UTC'));
            $serial = intdiv($dia->getTimestamp(), 86400) + 25569;

            return ["<c r=\"{$referencia}\" s=\"".self::ESTILO_DATA."\"><v>{$serial}</v></c>", 10];
        }

        if (is_bool($valor)) {
            $valor = $valor ? 'Sim' : 'Não';
        }

        if (is_int($valor)) {
            return ["<c r=\"{$referencia}\"><v>{$valor}</v></c>", strlen((string) $valor)];
        }

        if (is_float($valor)) {
            $exibido = number_format($valor, 2, ',', '.');

            return ["<c r=\"{$referencia}\" s=\"".self::ESTILO_DECIMAL.'"><v>'.round($valor, 2).'</v></c>', strlen($exibido)];
        }

        $texto = (string) $valor;
        $estilo = $cabecalho ? self::ESTILO_CABECALHO : self::ESTILO_TEXTO;
        $limpo = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $texto) ?? '';
        $escapado = htmlspecialchars($limpo, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $tamanho = mb_strlen($texto) + ($cabecalho ? 1 : 0);

        return ["<c r=\"{$referencia}\" s=\"{$estilo}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escapado}</t></is></c>", $tamanho];
    }

    /** 0 → A, 25 → Z, 26 → AA… */
    private static function coluna(int $indice): string
    {
        $letras = '';
        for ($n = $indice + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letras = chr(65 + ($n - 1) % 26).$letras;
        }

        return $letras;
    }

    private static function estilos(): string
    {
        // cellXfs: 0 texto · 1 decimal (#,##0.00) · 2 data (dd/mm/yyyy) · 3 cabeçalho em negrito
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/></numFmts>'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private static function tiposConteudo(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function relacoesRaiz(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function pastaTrabalho(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Planilha1" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private static function relacoesPasta(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }
}
