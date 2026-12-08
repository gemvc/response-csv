# gemvc/response-csv

RFC 4180 CSV HTTP response package for [GEMVC](https://gemvc.de), implementing [`gemvc/response-contracts`](https://github.com/gemvc/response-contracts).

## Installation

```bash
composer require gemvc/response-csv
```

## Usage

```php
use Gemvc\Response\Csv\CsvResponse;

public function export(): CsvResponse
{
    return CsvResponse::download([
        ['id' => 1, 'name' => 'Alice'],
        ['id' => 2, 'name' => 'Bob'],
    ], 'users.csv', includeBom: true);
}
```

## License

MIT
