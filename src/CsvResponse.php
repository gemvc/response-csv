<?php

declare(strict_types=1);

namespace Gemvc\Response\Csv;

use Gemvc\Response\Contracts\DocumentableResponseInterface;
use Gemvc\Response\Contracts\ResponseDocSpec;
use Gemvc\Response\Contracts\ResponseInterface;

/**
 * RFC 4180 CSV HTTP response for GEMVC exports (Apache, Nginx, FrankenPHP, OpenSwoole).
 */
class CsvResponse implements ResponseInterface, DocumentableResponseInterface
{
    private string $body;
    private int $statusCode;
    /** @var array<string, string|list<string>> */
    private array $headers;

    /**
     * @param list<array<int|string, mixed>> $rows Tabular rows (associative or indexed)
     * @param list<string>|null $columns Explicit header row (auto-derived from first associative row if null)
     * @param string|null $filename Optional attachment filename (e.g. `users.csv`)
     * @param string $delimiter CSV delimiter (default `,`)
     * @param bool $includeBom Prepend UTF-8 BOM for Excel compatibility
     * @param int $statusCode HTTP status code
     * @param array<string, string|list<string>> $headers Additional headers
     */
    public function __construct(
        array $rows,
        ?array $columns = null,
        ?string $filename = null,
        string $delimiter = ',',
        bool $includeBom = false,
        int $statusCode = 200,
        array $headers = [],
    ) {
        $this->statusCode = $statusCode;
        $this->body = ($includeBom ? "\xEF\xBB\xBF" : '') . self::encodeCsv($rows, $columns, $delimiter);

        $baseHeaders = ['Content-Type' => self::mediaType()];
        if ($filename !== null && $filename !== '') {
            $safe = str_replace(["\r", "\n", '"', '\\', '/'], '_', $filename);
            $baseHeaders['Content-Disposition'] = "attachment; filename=\"{$safe}\"";
        }
        $this->headers = array_merge($baseHeaders, $headers);
    }

    /**
     * @param list<array<int|string, mixed>> $rows
     * @param list<string>|null $columns
     */
    public static function download(array $rows, string $filename = 'export.csv', ?array $columns = null, bool $includeBom = false): self
    {
        return new self($rows, $columns, $filename, ',', $includeBom, 200);
    }

    /**
     * @param string|list<string> $value
     */
    public function withHeader(string $name, string|array $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getContentType(): string
    {
        $ct = $this->headers['Content-Type'] ?? self::mediaType();
        return is_string($ct) ? $ct : self::mediaType();
    }

    /**
     * @return array<string, string|list<string>>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function show(): void
    {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $single) {
                    header("{$name}: {$single}", false);
                }
            } else {
                header("{$name}: {$value}", true);
            }
        }
        echo $this->body;
    }

    public function showSwoole(object $response): void
    {
        foreach ($this->headers as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $single) {
                    // @phpstan-ignore-next-line
                    $response->header($name, $single);
                }
            } else {
                // @phpstan-ignore-next-line
                $response->header($name, $value);
            }
        }
        // @phpstan-ignore-next-line
        $response->status($this->statusCode);
        // @phpstan-ignore-next-line
        $response->end($this->body);
    }

    public static function mediaType(): string
    {
        return 'text/csv; charset=utf-8';
    }

    public static function documentExample(mixed $example, int $statusCode = 200): ResponseDocSpec
    {
        if (is_string($example) && $example !== '') {
            $body = $example;
        } else {
            $rows = self::extractRows($example);
            $body = $rows !== [] ? self::encodeCsv($rows) : "id,name\n1,Example\n";
        }

        return new ResponseDocSpec(
            mediaType: self::mediaType(),
            syntaxHint: ResponseDocSpec::SYNTAX_CSV,
            exampleBody: $body,
            statusCode: $statusCode,
            headers: ['Content-Disposition' => 'attachment; filename="export.csv"'],
        );
    }

    /**
     * @param list<array<int|string, mixed>> $rows
     * @param list<string>|null $columns
     */
    public static function encodeCsv(array $rows, ?array $columns = null, string $delimiter = ','): string
    {
        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            return '';
        }

        try {
            if ($columns === null && $rows !== [] && !array_is_list($rows[0])) {
                $columns = array_map(static fn (int|string $k): string => (string) $k, array_keys($rows[0]));
            }

            if ($columns !== null && $columns !== []) {
                fputcsv($stream, $columns, $delimiter, '"', '');
            }

            foreach ($rows as $row) {
                $cells = [];
                if ($columns !== null && !array_is_list($row)) {
                    foreach ($columns as $col) {
                        $cells[] = self::stringifyCell($row[$col] ?? '');
                    }
                } else {
                    foreach ($row as $cell) {
                        $cells[] = self::stringifyCell($cell);
                    }
                }
                fputcsv($stream, $cells, $delimiter, '"', '');
            }

            rewind($stream);
            $csv = stream_get_contents($stream);
            return is_string($csv) ? $csv : '';
        } finally {
            fclose($stream);
        }
    }

    private static function stringifyCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_scalar($value)) {
            return (string) $value;
        }
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
        return is_string($encoded) ? $encoded : '';
    }

    /**
     * @return list<array<int|string, mixed>>
     */
    private static function extractRows(mixed $example): array
    {
        if (!is_array($example) || $example === []) {
            return [];
        }
        $source = isset($example['data']) && is_array($example['data']) ? $example['data'] : $example;
        if (!array_is_list($source)) {
            return [$source];
        }
        $rows = [];
        foreach ($source as $item) {
            if (is_array($item)) {
                $rows[] = $item;
            }
        }
        return $rows;
    }
}
