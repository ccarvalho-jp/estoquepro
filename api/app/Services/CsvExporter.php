<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExporter
{
    public function toString(array $headers, iterable $rows): string
    {
        $csv = "\xEF\xBB\xBF";
        $csv .= $this->record($headers);

        foreach ($rows as $row) {
            $csv .= $this->record($row);
        }

        return $csv;
    }

    public function stream(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return new StreamedResponse(
            function () use ($headers, $rows): void {
                echo "\xEF\xBB\xBF";
                echo $this->record($headers);

                $count = 0;
                foreach ($rows as $row) {
                    echo $this->record($row);
                    if (++$count % 500 === 0) {
                        flush();
                    }
                }
            },
            200,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ],
        );
    }

    private function record(iterable $cells): string
    {
        $fields = [];
        foreach ($cells as $cell) {
            $value = $this->cell($cell);
            if (strpbrk($value, ";\"\r\n") !== false) {
                $value = '"'.str_replace('"', '""', $value).'"';
            }
            $fields[] = $value;
        }

        return implode(';', $fields)."\r\n";
    }

    private function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_string($value)) {
            if ($value !== '' && str_contains('=+-@', $value[0])) {
                return "'".$value;
            }

            return $value;
        }

        return (string) $value;
    }
}
