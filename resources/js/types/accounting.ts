export interface CurrencyOption {
    id: number;
    code: string;
    name: string;
    symbol: string;
    decimal_places: number;
    is_base: boolean;
}

export type TaxCategory = 'vat' | 'wht' | 'excise';
export type TaxCalculationType = 'percentage' | 'manual_amount';
export type TaxDirection = 'add' | 'deduct';

export interface TaxOption {
    id: number;
    code: string;
    name: string;
    tax_category: TaxCategory;
    calculation_type: TaxCalculationType;
    rate: string | null;
    direction: TaxDirection;
    output_account_id: number | null;
    input_account_id: number | null;
}

export interface LineTaxSelection {
    tax_code: string;
    manual_amount?: string;
}

export interface CalculatedTaxItem {
    tax_id: number;
    tax_code: string;
    name: string;
    tax_category: TaxCategory;
    calculation_type: TaxCalculationType;
    direction: TaxDirection;
    rate: string | null;
    rate_label: string;
    tax_amount: string;
    tax_amount_etb: string;
}

export interface TaxBreakdownItem {
    tax_id: number;
    tax_code: string;
    tax_name: string;
    tax_category: string;
    calculation_type: string;
    rate: string | null;
    rate_label: string;
    direction: string;
    tax_amount: string;
    tax_amount_etb: string;
}

export interface TaxBreakdownSummary {
    items: TaxBreakdownItem[];
    total_tax_amount: string;
    total_tax_etb: string;
}

export interface LineTaxCalculation {
    base_amount: string;
    vat_total: string;
    excise_amount: string;
    wht_amount: string;
    net_amount: string;
    base_amount_etb: string;
    vat_total_etb: string;
    excise_amount_etb: string;
    wht_amount_etb: string;
    net_amount_etb: string;
    taxes: CalculatedTaxItem[];
}

export interface VoucherTaxTotals {
    currency_code: string;
    exchange_rate: string;
    subtotal_amount: string;
    vat_amount: string;
    excise_amount: string;
    wht_amount: string;
    total_tax_amount: string;
    total_tax_etb: string;
    total_amount: string;
    subtotal_etb: string;
    vat_etb: string;
    excise_etb: string;
    wht_etb: string;
    total_etb: string;
    tax_breakdown: TaxBreakdownItem[];
}
