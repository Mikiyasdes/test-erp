<?php

namespace App\Services\Accounting;

use App\Models\Accounting\Account;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountImportService
{
private const TYPES = [
    'asset',
    'liability',
    'equity',
    'revenue',
    'expense',
];

private const LEGACY_HEADERS = [
    'code',
    'name',
    'type',
    'parent_code',
    'is_group',
    'is_active',
    'description',
];

private const EXTENDED_HEADERS = [
    'code',
    'name',
    'type',
    'parent_code',
    'is_group',
    'is_active',
    'description',
    'is_cash_equivalent',
    'cash_flow_category',
    'cash_flow_adjustment',
];

private const CASH_FLOW_CATEGORIES = [
    'operating',
    'investing',
    'financing',
];

private const CASH_FLOW_ADJUSTMENTS = [
    'add_back',
    'deduct',
];

    public function import(UploadedFile $file): int
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'Unable to read the uploaded CSV file.',
            ]);
        }

        try {
            $headers = fgetcsv($handle);

            if (!$headers) {
                throw ValidationException::withMessages([
                    'file' => 'The CSV file is empty.',
                ]);
            }

            // Remove UTF-8 BOM and normalize header names.
            $headers = array_map(
                fn ($header) => strtolower(trim(
                    preg_replace('/^\xEF\xBB\xBF/', '', (string) $header)
                )),
                $headers
            );

            $requiredHeaders = [
                'code',
                'name',
                'type',
                'parent_code',
                'is_group',
                'is_active',
                'description',
            ];

$isExtendedFormat = $headers === self::EXTENDED_HEADERS;

if (!$isExtendedFormat && $headers !== self::LEGACY_HEADERS) {
    throw ValidationException::withMessages([
        'file' => 'Invalid CSV headers. Download and use the official template.',
    ]);
}

            $rows = [];
            $errors = [];
            $line = 1;

            while (($values = fgetcsv($handle)) !== false) {
                $line++;

                if ($values === [null] || $values === []) {
                    continue;
                }

                if (count($values) !== count($headers)) {
                    $errors[] = "Row {$line}: Incorrect number of columns.";
                    continue;
                }

$row = array_combine($headers, array_map(
    fn ($value) => trim((string) $value),
    $values
));

if (!$isExtendedFormat) {
    $row['is_cash_equivalent'] = 'FALSE';
    $row['cash_flow_category'] = '';
    $row['cash_flow_adjustment'] = '';
}

$row['line'] = $line;

$rows[] = $row;
            }

            if (empty($rows)) {
                throw ValidationException::withMessages([
                    'file' => 'The CSV file contains no account records.',
                ]);
            }

            $existingCodes = Account::pluck('code')->flip()->all();
            $seenCodes = [];
            $prepared = [];

            foreach ($rows as $row) {
                $line = $row['line'];
                $code = $row['code'];
                $name = $row['name'];
                $type = strtolower($row['type']);

                if ($code === '' || strlen($code) > 30) {
                    $errors[] = "Row {$line}: Account code is required and must not exceed 30 characters.";
                    continue;
                }

                if ($name === '' || strlen($name) > 150) {
                    $errors[] = "Row {$line}: Account name is required and must not exceed 150 characters.";
                    continue;
                }

                if (isset($existingCodes[$code]) || isset($seenCodes[$code])) {
                    $errors[] = "Row {$line}: Account code '{$code}' already exists.";
                    continue;
                }

                if (!in_array($type, self::TYPES, true)) {
                    $errors[] = "Row {$line}: Invalid account type '{$type}'.";
                    continue;
                }

                $isGroup = $this->parseBoolean($row['is_group']);
                $isActive = $row['is_active'] === ''
                    ? true
                    : $this->parseBoolean($row['is_active']);

$isCashEquivalent = $this->parseBoolean(
    $row['is_cash_equivalent']
);

$cashFlowCategory = strtolower(
    trim($row['cash_flow_category'])
);

$cashFlowAdjustment = strtolower(
    trim($row['cash_flow_adjustment'])
);

if ($isCashEquivalent === null) {
    $errors[] = "Row {$line}: is_cash_equivalent must be TRUE or FALSE.";
    continue;
}

if (
    $cashFlowCategory !== ''
    && !in_array($cashFlowCategory, self::CASH_FLOW_CATEGORIES, true)
) {
    $errors[] = "Row {$line}: Invalid cash flow category '{$cashFlowCategory}'.";
    continue;
}

if (
    $cashFlowAdjustment !== ''
    && !in_array($cashFlowAdjustment, self::CASH_FLOW_ADJUSTMENTS, true)
) {
    $errors[] = "Row {$line}: Invalid cash flow adjustment '{$cashFlowAdjustment}'.";
    continue;
}

if (
    $isGroup
    && (
        $isCashEquivalent
        || $cashFlowCategory !== ''
        || $cashFlowAdjustment !== ''
    )
) {
    $errors[] = "Row {$line}: Group accounts cannot have cash flow classifications.";
    continue;
}

if (
    $isCashEquivalent
    && (
        $type !== 'asset'
        || $isGroup
        || !$isActive
        || $cashFlowCategory !== ''
        || $cashFlowAdjustment !== ''
    )
) {
    $errors[] = "Row {$line}: Cash equivalents must be active asset ledger accounts without other cash flow classifications.";
    continue;
}

if (
    $cashFlowCategory !== ''
    && !in_array($type, ['asset', 'liability', 'equity'], true)
) {
    $errors[] = "Row {$line}: Cash flow categories can only be assigned to asset, liability, or equity accounts.";
    continue;
}

if (
    $cashFlowAdjustment !== ''
    && !in_array($type, ['revenue', 'expense'], true)
) {
    $errors[] = "Row {$line}: Cash flow adjustments can only be assigned to revenue or expense accounts.";
    continue;
}

                $seenCodes[$code] = true;

$prepared[] = [
    'line' => $line,
    'code' => $code,
    'name' => $name,
    'type' => $type,
    'parent_code' => $row['parent_code'],
    'is_group' => $isGroup,
    'is_active' => $isActive,
    'is_cash_equivalent' => $isCashEquivalent,
    'cash_flow_category' => $cashFlowCategory ?: null,
    'cash_flow_adjustment' => $cashFlowAdjustment ?: null,
    'description' => $row['description'] ?: null,
];
            }

            $availableParents = Account::all()
                ->keyBy('code')
                ->map(fn ($account) => [
                    'id' => $account->id,
                    'type' => $account->type,
                    'is_group' => $account->is_group,
                    'is_active' => $account->is_active,
                ])
                ->all();

            // Resolve parent accounts in dependency order.
            $pending = $prepared;
            $resolved = [];

            while (count($pending) > 0) {
                $progress = false;
                $nextPending = [];

                foreach ($pending as $row) {
                    $parentCode = $row['parent_code'];

                    if ($parentCode === '') {
                        $row['parent_id'] = null;
                    } elseif (isset($availableParents[$parentCode])) {
                        $parent = $availableParents[$parentCode];

                        if (!$parent['is_group']) {
                            $errors[] = "Row {$row['line']}: Parent '{$parentCode}' is not a group account.";
                            continue;
                        }

                        if (!$parent['is_active']) {
                            $errors[] = "Row {$row['line']}: Parent '{$parentCode}' is inactive.";
                            continue;
                        }

                        if ($parent['type'] !== $row['type']) {
                            $errors[] = "Row {$row['line']}: Parent and child must have the same account type.";
                            continue;
                        }

                        $row['parent_id'] = $parent['id'];
                    } else {
                        $nextPending[] = $row;
                        continue;
                    }

                    $availableParents[$row['code']] = [
                        'id' => null,
                        'type' => $row['type'],
                        'is_group' => $row['is_group'],
                        'is_active' => $row['is_active'],
                    ];

                    $resolved[] = $row;
                    $progress = true;
                }

                if (!$progress) {
                    foreach ($nextPending as $row) {
                        $errors[] = "Row {$row['line']}: Parent account '{$row['parent_code']}' does not exist or cannot be resolved.";
                    }

                    break;
                }

                $pending = $nextPending;
            }

            if (!empty($errors)) {
                throw ValidationException::withMessages([
                    'file' => implode("\n", $errors),
                ]);
            }

return DB::transaction(function () use ($resolved) {
    $created = [];

    foreach ($resolved as $row) {
        $parentId = null;

        if ($row['parent_code'] !== '') {
            $parentId = Account::where(
                'code',
                $row['parent_code']
            )->value('id');
        }

$account = Account::create([
    'code' => $row['code'],
    'name' => $row['name'],
    'type' => $row['type'],
    'parent_id' => $parentId,
    'is_group' => $row['is_group'],
    'is_active' => $row['is_active'],
    'is_cash_equivalent' => $row['is_cash_equivalent'],
    'cash_flow_category' => $row['cash_flow_category'],
    'cash_flow_adjustment' => $row['cash_flow_adjustment'],
    'description' => $row['description'],
]);

        $created[$row['code']] = $account->id;
    }

    return count($created);
});
        } finally {
            fclose($handle);
        }
    }

    private function parseBoolean(string $value): ?bool
    {
        return match (strtolower(trim($value))) {
            'true', '1', 'yes' => true,
            'false', '0', 'no' => false,
            default => null,
        };
    }
}
