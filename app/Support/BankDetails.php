<?php

namespace App\Support;

/**
 * Company bank accounts shown on invoices as a "payment details" table:
 * one column per account, one row per field (Bank, IBAN, SWIFT, …).
 */
class BankDetails
{
    public const MAX_ACCOUNTS = 4;

    /**
     * Row fields in display order (excluding the column heading "label").
     *
     * @return array<string, string>
     */
    public static function fields(): array
    {
        return [
            'bank' => __('Bank Name'),
            'address' => __('Bank Address'),
            'sort_code' => __('Sort Code'),
            'account_no' => __('Account Number'),
            'account_name' => __('Account Name'),
            'iban' => __('IBAN'),
            'swift' => __('SWIFT Code'),
        ];
    }

    /**
     * Keep only accounts that have at least one filled field, trimmed and with every key present.
     *
     * @param  mixed  $accounts
     * @return array<int, array<string, string>>
     */
    public static function clean(mixed $accounts): array
    {
        if (! is_array($accounts)) {
            return [];
        }

        $keys = array_merge(['label'], array_keys(self::fields()));
        $out = [];

        foreach ($accounts as $row) {
            if (! is_array($row)) {
                continue;
            }
            $clean = [];
            foreach ($keys as $key) {
                $clean[$key] = trim((string) ($row[$key] ?? ''));
            }
            if (implode('', $clean) !== '') {
                $out[] = $clean;
            }
            if (count($out) >= self::MAX_ACCOUNTS) {
                break;
            }
        }

        return $out;
    }

    /**
     * Fields that at least one account fills in — empty rows are hidden on the invoice.
     *
     * @param  array<int, array<string, string>>  $accounts
     * @return array<string, string>
     */
    public static function usedFields(array $accounts): array
    {
        return array_filter(
            self::fields(),
            fn (string $label, string $key) => collect($accounts)->contains(fn ($a) => ($a[$key] ?? '') !== ''),
            ARRAY_FILTER_USE_BOTH
        );
    }
}
