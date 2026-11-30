<?php

namespace App\Imports;

use Generator;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Reads an .xlsx workbook row by row, so large files don't fill the memory. Only values are read:
 * formulas give their last calculated value, and dates come as Excel day numbers (see CsvReader::date).
 */
final class XlsxReader
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /** @var array<string, string> sheet name => path in the zip */
    private array $sheets = [];

    /** @var list<string> */
    private array $strings = [];

    private function __construct(private string $path) {}

    /** @throws RuntimeException with a message for the admin */
    public static function open(string $path): self
    {
        $reader = new self($path);
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('The file is not an Excel workbook (.xlsx).');
        }
        try {
            $workbook = $zip->getFromName('xl/workbook.xml');
            $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if ($workbook === false || $rels === false) {
                throw new RuntimeException('The file is not an Excel workbook (.xlsx).');
            }
            $targets = [];
            $relXml = simplexml_load_string($rels);
            foreach ($relXml->Relationship as $rel) {
                $target = ltrim((string) $rel['Target'], '/');
                $targets[(string) $rel['Id']] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
            $bookXml = simplexml_load_string($workbook);
            foreach ($bookXml->sheets->sheet as $sheet) {
                $id = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                if (isset($targets[$id])) {
                    $reader->sheets[(string) $sheet['name']] = $targets[$id];
                }
            }
            $shared = $zip->getFromName('xl/sharedStrings.xml');
            if ($shared !== false) {
                $reader->strings = self::sharedStrings($shared);
            }
        } finally {
            $zip->close();
        }

        return $reader;
    }

    /** @return list<string> */
    public function sheetNames(): array
    {
        return array_keys($this->sheets);
    }

    /**
     * Each row as a list of trimmed strings, from column A; empty rows are skipped.
     *
     * @return Generator<int, list<string>> row number => cells
     */
    public function rows(string $sheet): Generator
    {
        $part = $this->sheets[$sheet] ?? throw new RuntimeException("The workbook has no sheet \"$sheet\".");
        $xml = new XMLReader;
        if (! $xml->open('zip://'.$this->path.'#'.$part)) {
            throw new RuntimeException("The sheet \"$sheet\" can't be read.");
        }
        try {
            $row = null;
            $number = 0;
            $cell = null;
            $type = null;
            $value = '';
            while ($xml->read()) {
                if ($xml->nodeType === XMLReader::ELEMENT) {
                    switch ($xml->localName) {
                        case 'row':
                            $row = [];
                            $number = (int) $xml->getAttribute('r') ?: $number + 1;
                            if ($xml->isEmptyElement) {
                                $row = null;
                            }
                            break;
                        case 'c':
                            $cell = self::column((string) $xml->getAttribute('r'), count($row ?? []));
                            $type = $xml->getAttribute('t');
                            $value = '';
                            if ($xml->isEmptyElement) {
                                $cell = null;
                            }
                            break;
                        case 'v':
                            $value = $xml->readString();
                            break;
                        case 'is':
                            $value = self::text(simplexml_load_string($xml->readOuterXml()));
                            break;
                    }
                } elseif ($xml->nodeType === XMLReader::END_ELEMENT) {
                    if ($xml->localName === 'c' && $cell !== null && $row !== null) {
                        $row[$cell] = trim($type === 's' ? ($this->strings[(int) $value] ?? '') : ($type === 'b' ? ($value === '1' ? 'TRUE' : 'FALSE') : $value));
                        $cell = null;
                    } elseif ($xml->localName === 'row' && $row !== null) {
                        if (array_filter($row, fn ($v) => $v !== '') !== []) {
                            $out = array_fill(0, max(array_keys($row)) + 1, '');
                            foreach ($row as $i => $v) {
                                $out[$i] = $v;
                            }
                            yield $number => $out;
                        }
                        $row = null;
                    }
                }
            }
        } finally {
            $xml->close();
        }
    }

    /** Zero-based column of a reference like "AB12"; the next one when the reference is missing. */
    private static function column(string $ref, int $next): int
    {
        if (! preg_match('/^([A-Z]+)/', $ref, $m)) {
            return $next;
        }
        $n = 0;
        foreach (str_split($m[1]) as $ch) {
            $n = $n * 26 + ord($ch) - 64;
        }

        return $n - 1;
    }

    /** @return list<string> */
    private static function sharedStrings(string $xml): array
    {
        $out = [];
        $reader = new XMLReader;
        $reader->XML($xml);
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $out[] = self::text(simplexml_load_string($reader->readOuterXml()));
            }
        }
        $reader->close();

        return $out;
    }

    /** The text of a string item, with rich text runs joined and phonetic hints left out. */
    private static function text(\SimpleXMLElement|false $node): string
    {
        if ($node === false) {
            return '';
        }
        $node->registerXPathNamespace('m', self::NS);
        $parts = $node->xpath('./m:t | ./m:r/m:t') ?: [];

        return implode('', array_map('strval', $parts));
    }
}
