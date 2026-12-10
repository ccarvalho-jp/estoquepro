<?php

namespace Tests\Unit;

use App\Services\CsvExporter;
use Tests\TestCase;

class CsvExporterTest extends TestCase
{
    public function test_serializes_headers_and_rows_as_csv(): void
    {
        $csv = (new CsvExporter())->toString(
            ['Name', 'Amount', 'Note'],
            [['Ana', '12,34', 'ok']],
        );

        $this->assertSame("\xEF\xBB\xBFName;Amount;Note\r\nAna;12,34;ok\r\n", $csv);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("\r\n", $csv);
    }

    public function test_escapes_fields_and_sanitizes_text_only(): void
    {
        $csv = (new CsvExporter())->toString(
            ['=Header'],
            [['pa;is'], ['a"b'], ["line\nbreak"], ['=1+1'], ['+55'], ['-danger'], ['@cmd'], [-5], ['12,34'], [null]],
        );

        $this->assertSame(
            "\xEF\xBB\xBF'=Header\r\n\"pa;is\"\r\n\"a\"\"b\"\r\n\"line\nbreak\"\r\n'=1+1\r\n'+55\r\n'-danger\r\n'@cmd\r\n-5\r\n12,34\r\n\r\n",
            $csv,
        );
    }

    public function test_empty_rows_produces_only_header(): void
    {
        $this->assertSame("\xEF\xBB\xBFName;Value\r\n", (new CsvExporter())->toString(['Name', 'Value'], []));
    }

    public function test_stream_consumes_a_generator_without_changing_the_body(): void
    {
        $rows = (function (): \Generator {
            yield ['Ana'];
            yield ['Bia'];
        })();

        $response = (new CsvExporter())->stream('report.csv', ['Name'], $rows);

        ob_start();
        $response->sendContent();
        $body = ob_get_clean();

        $this->assertSame("\xEF\xBB\xBFName\r\nAna\r\nBia\r\n", $body);
    }

    public function test_stream_returns_csv_attachment_with_same_body(): void
    {
        $exporter = new CsvExporter();
        $response = $exporter->stream('report.csv', ['Name'], [['Ana']]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/csv; charset=UTF-8', $response->headers->get('Content-Type'));
        $this->assertSame('attachment; filename="report.csv"', $response->headers->get('Content-Disposition'));

        ob_start();
        $response->sendContent();
        $body = ob_get_clean();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertSame($exporter->toString(['Name'], [['Ana']]), $body);
    }
}
