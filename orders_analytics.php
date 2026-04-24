<?php

declare(strict_types=1);

final class CSVDataException extends RuntimeException
{
}

final class OrderAnalytics
{
    private const EXPECTED_HEADERS = ['order_id', 'sku', 'quantity', 'price'];

    public static function buildReport(string $csvPath): array
    {
        $orders = self::loadOrders($csvPath);

        return [
            'total_revenue' => self::calculateTotalRevenue($orders),
            'best_selling_sku' => self::findBestSellingSku($orders),
        ];
    }

    private static function loadOrders(string $csvPath): array
    {
        if (!is_file($csvPath)) {
            throw new RuntimeException(sprintf('CSV file not found: %s', $csvPath));
        }

        $handle = fopen($csvPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException(sprintf('Unable to open CSV file: %s', $csvPath));
        }

        try {
            $headers = fgetcsv($handle);
            if ($headers === false) {
                throw new CSVDataException('CSV file is empty or missing a header row.');
            }

            $normalizedHeaders = array_map(
                static fn($header) => trim((string) $header),
                $headers
            );

            $missingHeaders = array_diff(self::EXPECTED_HEADERS, $normalizedHeaders);
            if ($missingHeaders !== []) {
                throw new CSVDataException(
                    sprintf(
                        'Missing required header(s): %s.',
                        implode(', ', $missingHeaders)
                    )
                );
            }

            $orders = [];
            $lineNumber = 2;

            while (($row = fgetcsv($handle)) !== false) {
                if (self::isEmptyRow($row)) {
                    $lineNumber++;
                    continue;
                }

                $order = array_combine($normalizedHeaders, $row);
                if ($order === false) {
                    throw new CSVDataException(
                        sprintf('Line %d: invalid CSV structure.', $lineNumber)
                    );
                }

                $orders[] = self::parseOrder($order, $lineNumber);
                $lineNumber++;
            }
        } finally {
            fclose($handle);
        }

        if ($orders === []) {
            throw new CSVDataException('CSV file does not contain any order rows.');
        }

        return $orders;
    }

    private static function parseOrder(array $row, int $lineNumber): array
    {
        $normalizedRow = [];
        foreach (self::EXPECTED_HEADERS as $field) {
            $normalizedRow[$field] = trim((string) ($row[$field] ?? ''));
        }

        $missingFields = [];
        foreach ($normalizedRow as $field => $value) {
            if ($value === '') {
                $missingFields[] = $field;
            }
        }

        if ($missingFields !== []) {
            throw new CSVDataException(
                sprintf(
                    'Line %d: missing value for %s.',
                    $lineNumber,
                    implode(', ', $missingFields)
                )
            );
        }

        if (filter_var($normalizedRow['quantity'], FILTER_VALIDATE_INT) === false) {
            throw new CSVDataException(
                sprintf(
                    "Line %d: quantity must be an integer, got '%s'.",
                    $lineNumber,
                    $normalizedRow['quantity']
                )
            );
        }

        $quantity = (int) $normalizedRow['quantity'];
        if ($quantity < 0) {
            throw new CSVDataException(
                sprintf('Line %d: quantity must be zero or greater.', $lineNumber)
            );
        }

        if (!is_numeric($normalizedRow['price'])) {
            throw new CSVDataException(
                sprintf(
                    "Line %d: price must be numeric, got '%s'.",
                    $lineNumber,
                    $normalizedRow['price']
                )
            );
        }

        $price = (float) $normalizedRow['price'];
        if ($price < 0) {
            throw new CSVDataException(
                sprintf('Line %d: price must be zero or greater.', $lineNumber)
            );
        }

        return [
            'order_id' => $normalizedRow['order_id'],
            'sku' => $normalizedRow['sku'],
            'quantity' => $quantity,
            'price' => $price,
        ];
    }

    private static function calculateTotalRevenue(array $orders): float
    {
        $totalRevenue = 0.0;

        foreach ($orders as $order) {
            $totalRevenue += $order['quantity'] * $order['price'];
        }

        return $totalRevenue;
    }

    private static function findBestSellingSku(array $orders): array
    {
        $quantitiesBySku = [];

        foreach ($orders as $order) {
            $sku = $order['sku'];
            $quantitiesBySku[$sku] = ($quantitiesBySku[$sku] ?? 0) + $order['quantity'];
        }

        ksort($quantitiesBySku);

        $bestSku = null;
        $bestQuantity = -1;

        foreach ($quantitiesBySku as $sku => $quantity) {
            if ($quantity > $bestQuantity) {
                $bestSku = $sku;
                $bestQuantity = $quantity;
            }
        }

        return [
            'sku' => $bestSku,
            'total_quantity' => $bestQuantity,
        ];
    }

    private static function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}

function renderReport(array $report): string
{
    return sprintf(
        "{\n  \"total_revenue\": %.2f,\n  \"best_selling_sku\": {\n    \"sku\": \"%s\",\n    \"total_quantity\": %d\n  }\n}\n",
        $report['total_revenue'],
        $report['best_selling_sku']['sku'],
        $report['best_selling_sku']['total_quantity']
    );
}

$csvPath = $argv[1] ?? 'allsome_interview_test_orders (1).csv';

try {
    $report = OrderAnalytics::buildReport($csvPath);
    echo renderReport($report);
    exit(0);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
