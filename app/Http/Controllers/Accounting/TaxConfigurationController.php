<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Accounting\Account;
use App\Models\Accounting\Tax;
use App\Support\Accounting\Money;
use Database\Seeders\TaxAccountSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TaxConfigurationController extends Controller
{
    public function index(): Response
    {
        $taxes = Tax::query()
            ->with(['inputAccount:id,code,name,type', 'outputAccount:id,code,name,type'])
            ->ordered()
            ->get();

        $accounts = Account::query()
            ->where('is_active', true)
            ->where('is_group', false)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'type']);

        return Inertia::render('Accounting/Taxes/Index', [
            'taxes' => $taxes,
            'accounts' => $accounts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtolower(trim((string) $request->input('code', ''))),
        ]);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('taxes', 'code'),
            ],
            'name' => ['required', 'string', 'max:100'],
            'tax_category' => ['required', Rule::in(['vat', 'wht', 'excise'])],
            'calculation_type' => ['required', Rule::in(['percentage', 'manual_amount'])],
            'rate' => [
                Rule::requiredIf(fn () => $request->input('calculation_type') === 'percentage'),
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],
            'input_account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_group', false)),
            ],
            'output_account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_group', false)),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['direction'] = $validated['tax_category'] === 'wht' ? 'deduct' : 'add';
        $validated['rate'] = $validated['calculation_type'] === 'manual_amount'
            ? null
            : Money::normalize($validated['rate'] ?? 0, 4);
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['sort_order'] = ((int) Tax::query()->max('sort_order')) + 1;

        $tax = Tax::create($validated);

        return redirect()
            ->route('taxes.index')
            ->with('success', "Tax [{$tax->name}] created successfully.");
    }

    public function setupDefaults(): RedirectResponse
    {
        app(TaxAccountSeeder::class)->run();

        return redirect()
            ->route('taxes.index')
            ->with('success', 'Default tax Chart of Accounts and tax mappings verified and configured.');
    }

    public function update(Request $request, Tax $tax): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'tax_category' => ['sometimes', 'required', Rule::in(['vat', 'wht', 'excise'])],
            'calculation_type' => ['sometimes', 'required', Rule::in(['percentage', 'manual_amount'])],
            'rate' => [
                'sometimes',
                Rule::requiredIf(fn () => ($request->input('calculation_type') ?? $tax->calculation_type) === 'percentage'),
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],
            'input_account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_group', false)),
            ],
            'output_account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where(fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_group', false)),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category = $validated['tax_category'] ?? $tax->tax_category;
        $calcType = $validated['calculation_type'] ?? $tax->calculation_type;

        $validated['direction'] = $category === 'wht' ? 'deduct' : 'add';

        if ($calcType === 'manual_amount') {
            $validated['rate'] = null;
        } elseif (array_key_exists('rate', $validated) && $validated['rate'] !== null) {
            $validated['rate'] = Money::normalize($validated['rate'], 4);
        }

        $tax->update($validated);

        return redirect()
            ->route('taxes.index')
            ->with('success', "Tax configuration updated for {$tax->name}.");
    }
}
