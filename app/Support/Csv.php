<?php

namespace App\Support;

use Illuminate\Http\Response;

/**
 * Arquivos CSV das exportações (clientes, vendas, estoque): separados por
 * ";" e com BOM UTF-8, para o Excel em português abrir com acentos e colunas
 * certas.
 *
 * Toda célula de texto que começa com =, +, -, @, tab ou quebra de linha
 * ganha um apóstrofo na frente: sem isso, um nome de cliente como
 * "=HYPERLINK(...)" viraria uma fórmula ao abrir a planilha (CSV injection).
 * Números (inclusive negativos, como "-5" ou "-1.234,56") ficam como estão.
 */
class Csv
{
    /**
     * @param  array<int, array<int, mixed>>  $linhas  a primeira é o cabeçalho
     */
    public static function resposta(array $linhas, string $nomeArquivo): Response
    {
        $saida = fopen('php://temp', 'r+');

        foreach ($linhas as $linha) {
            fputcsv($saida, array_map([self::class, 'celula'], $linha), ';');
        }

        rewind($saida);
        $csv = stream_get_contents($saida);
        fclose($saida);

        return response("\xEF\xBB\xBF".$csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nomeArquivo}\"",
        ]);
    }

    public static function celula(mixed $valor): mixed
    {
        if (! is_string($valor) || $valor === '') {
            return $valor;
        }

        if (preg_match('/^-?[\d.,]+$/', $valor)) {
            return $valor;
        }

        return preg_match('/^[=+\-@\t\r\n]/', $valor) ? "'".$valor : $valor;
    }
}
