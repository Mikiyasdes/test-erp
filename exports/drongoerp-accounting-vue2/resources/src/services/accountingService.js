import axios from 'axios';

/**
 * Centralized Accounting API adapter for DrongoERP's Vue 2 SPA.
 * Adjust the endpoint paths below if DrongoERP mounts API routes under a
 * versioned prefix or existing accounting resource names.
 */

export const VOUCHER_RESOURCE_MAP = {
    payment_voucher: {
        endpoint: 'payment-vouchers',
        title: 'Payment Vouchers',
        createTitle: 'Create Payment Voucher',
        settlementField: 'bank_account_id',
        settlementLabel: 'Bank Account',
        counterpartyField: 'payee_name',
        counterpartyLabel: 'Payee',
        dateField: 'voucher_date',
        numberField: 'voucher_number',
        modeLabel: 'Total Payable',
        supportsPaymentType: true,
        paymentMethods: [
            { value: 'bank_transfer', label: 'Bank Transfer' },
            { value: 'cheque', label: 'Cheque' },
            { value: 'other', label: 'Other' },
        ],
        defaultMethod: 'bank_transfer',
        hasCashFlowActivity: true,
        requireCashFlowActivity: true,
    },
    cash_payment_voucher: {
        endpoint: 'cash-payment-vouchers',
        title: 'Cash Payment Vouchers',
        createTitle: 'Create Cash Payment Voucher',
        settlementField: 'cash_account_id',
        settlementLabel: 'Cash Account',
        counterpartyField: 'payee_name',
        counterpartyLabel: 'Payee',
        dateField: 'voucher_date',
        numberField: 'voucher_number',
        modeLabel: 'Total Payable',
        supportsPaymentType: true,
        paymentMethods: [
            { value: 'cash', label: 'Cash' },
            { value: 'other', label: 'Other' },
        ],
        defaultMethod: 'cash',
        hasCashFlowActivity: true,
        requireCashFlowActivity: true,
    },
    petty_cash_payment_voucher: {
        endpoint: 'petty-cash-payment-vouchers',
        title: 'Petty Cash Payment Vouchers',
        createTitle: 'Create Petty Cash Payment Voucher',
        settlementField: 'petty_cash_account_id',
        settlementLabel: 'Petty Cash Account',
        counterpartyField: 'payee_name',
        counterpartyLabel: 'Payee',
        dateField: 'voucher_date',
        numberField: 'voucher_number',
        modeLabel: 'Total Payable',
        supportsPaymentType: false,
        paymentMethods: [],
        defaultMethod: '',
        hasCashFlowActivity: false,
        requireCashFlowActivity: false,
        lineAccountFilter: 'expense',
    },
    cash_receipt_voucher: {
        endpoint: 'cash-receipt-vouchers',
        title: 'Cash Receipt Vouchers',
        createTitle: 'Create Cash Receipt Voucher',
        settlementField: 'receiving_account_id',
        settlementLabel: 'Receiving Cash / Bank Account',
        counterpartyField: 'received_from',
        counterpartyLabel: 'Received From',
        dateField: 'voucher_date',
        numberField: 'voucher_number',
        modeLabel: 'Total Receivable',
        supportsPaymentType: false,
        paymentMethods: [
            { value: 'cash', label: 'Cash' },
            { value: 'bank_transfer', label: 'Bank Transfer' },
            { value: 'cheque', label: 'Cheque' },
            { value: 'other', label: 'Other' },
        ],
        defaultMethod: 'cash',
        hasCashFlowActivity: true,
        requireCashFlowActivity: true,
    },
    cash_sales_invoice: {
        endpoint: 'cash-sales-invoices',
        title: 'Cash Sales Invoices',
        createTitle: 'Create Cash Sales Invoice',
        settlementField: 'receiving_account_id',
        settlementLabel: 'Receiving Cash / Bank Account',
        counterpartyField: 'customer_name',
        counterpartyLabel: 'Customer',
        dateField: 'invoice_date',
        numberField: 'invoice_number',
        modeLabel: 'Total Receivable',
        supportsPaymentType: false,
        paymentMethods: [
            { value: 'cash', label: 'Cash' },
            { value: 'bank_transfer', label: 'Bank Transfer' },
            { value: 'cheque', label: 'Cheque' },
            { value: 'other', label: 'Other' },
        ],
        defaultMethod: 'cash',
        hasCashFlowActivity: false,
        requireCashFlowActivity: false,
        lineAccountFilter: 'revenue',
    },
    journal_voucher: {
        endpoint: 'journal-vouchers',
        title: 'Journal Vouchers',
        createTitle: 'Create Journal Voucher',
        dateField: 'voucher_date',
        numberField: 'voucher_number',
        hasCashFlowActivity: true,
    },
};

export default {
    // Chart of Accounts & CSV Import
    getAccounts() {
        return axios.get('accounts');
    },
    createAccount(payload) {
        return axios.post('accounts', payload);
    },
    importAccounts(formData) {
        return axios.post('accounts/import', formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    },
    getAccountImportTemplateUrl() {
        return 'accounts/import-template';
    },

    // Fiscal Years
    getFiscalYears() {
        return axios.get('fiscal-years');
    },
    createFiscalYear(payload) {
        return axios.post('fiscal-years', payload);
    },
    openFiscalYear(id) {
        return axios.post('fiscal-years/' + id + '/open');
    },
    closeFiscalYear(id) {
        return axios.post('fiscal-years/' + id + '/close');
    },

    // Accounting Periods
    getAccountingPeriods(params) {
        return axios.get('accounting-periods', { params: params });
    },
    closeAccountingPeriod(id) {
        return axios.post('accounting-periods/' + id + '/close');
    },

    // Tax Configuration
    getTaxes() {
        return axios.get('taxes');
    },
    createTax(payload) {
        return axios.post('taxes', payload);
    },
    updateTax(id, payload) {
        return axios.patch('taxes/' + id, payload);
    },
    setupDefaultTaxes() {
        return axios.post('taxes/setup-defaults');
    },

    // Income Statement & Financial Reports
    getIncomeStatement(params) {
        return axios.get('income-statement', { params: params });
    },
    getBalanceSheet(params) {
        return axios.get('balance-sheet', { params: params });
    },
    getGeneralLedger(params) {
        return axios.get('general-ledger', { params: params });
    },
    getTrialBalance(params) {
        return axios.get('trial-balance', { params: params });
    },

    // Vouchers
    getVouchers(endpoint, params) {
        return axios.get(endpoint, { params: params });
    },
    getVoucherFormMeta(endpoint) {
        return axios.get(endpoint + '/create');
    },
    createVoucher(endpoint, payload) {
        return axios.post(endpoint, payload);
    },
    getVoucher(endpoint, id) {
        return axios.get(endpoint + '/' + id);
    },
    postVoucher(endpoint, id) {
        return axios.post(endpoint + '/' + id + '/post');
    },

    // Journal Entries
    getJournalEntries(params) {
        return axios.get('journal-entries', { params: params });
    },
    getJournalEntry(id) {
        return axios.get('journal-entries/' + id);
    },
    getJournalEntryEditData(id) {
        return axios.get('journal-entries/' + id + '/edit');
    },
    updateJournalEntry(id, payload) {
        return axios.put('journal-entries/' + id, payload);
    },
    postJournalEntry(id) {
        return axios.post('journal-entries/' + id + '/post');
    },
    reverseJournalEntry(id) {
        return axios.post('journal-entries/' + id + '/reverse');
    },
};
