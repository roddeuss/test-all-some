# Allsome Interview Test Solution

This solution is implemented in PHP and processes the provided orders CSV file to produce:

- Total revenue: sum of `quantity * price`
- Best-selling SKU: highest total quantity sold
- JSON output in the format requested by the test

## Files

- `orders_analytics.php`: main program
- `allsome_interview_test_orders (1).csv`: input dataset
- `example_output.json`: generated example output

## Requirements

- PHP 8.1+ recommended

## How to Run

```bash
php orders_analytics.php "allsome_interview_test_orders (1).csv"
```

If no file path is passed, the script uses `allsome_interview_test_orders (1).csv` by default.

## Example Output

```json
{
  "total_revenue": 710.00,
  "best_selling_sku": {
    "sku": "SKU-A123",
    "total_quantity": 5
  }
}
```

## Notes

- The provided CSV results in `total_revenue = 710.00`.
- There is a tie for best-selling quantity between `SKU-A123` and `SKU-C789` with total quantity `5`.
- To keep the output deterministic, the script chooses the lexicographically smaller SKU when quantities tie.

## Error Handling

The script validates:

- Missing file
- Empty CSV
- Missing required headers
- Missing field values
- Invalid `quantity`
- Invalid `price`
- Negative `quantity` or `price`
