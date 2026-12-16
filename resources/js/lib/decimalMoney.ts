const INTERNAL_SCALE = 8;
const SCALE_FACTOR = 10n ** BigInt(INTERNAL_SCALE);

export type DecimalInput = string | number | null | undefined;

function normalizeInput(value: DecimalInput): string {
    if (value === null || value === undefined || value === '') {
        return '0';
    }

    const raw = String(value).trim().replace(/,/g, '');
    if (raw === '' || raw === '-' || raw === '+') {
        return '0';
    }

    // Handle scientific notation safely if browser input emits it
    if (/^[+-]?\d+(\.\d+)?[eE][+-]?\d+$/.test(raw)) {
        const parsed = Number(raw);
        return Number.isFinite(parsed) ? parsed.toFixed(INTERNAL_SCALE) : '0';
    }

    const match = raw.match(/^([+-])?(\d*)(?:\.(\d*))?$/);
    if (!match) {
        return '0';
    }

    const sign = match[1] === '-' ? '-' : '';
    const intPart = match[2] || '0';
    const fracPart = match[3] || '';

    return `${sign}${intPart}.${fracPart}`;
}

export function toScaledBigInt(
    value: DecimalInput,
    scale: number = INTERNAL_SCALE,
): bigint {
    const normalized = normalizeInput(value);
    const isNeg = normalized.startsWith('-');
    const unsigned = isNeg ? normalized.slice(1) : normalized;
    const [intPart = '0', fracPart = ''] = unsigned.split('.');

    const padded = fracPart.padEnd(scale + 1, '0');
    const mainFrac = padded.slice(0, scale);
    const nextDigit = Number(padded[scale] ?? '0');

    let combined = BigInt(intPart + mainFrac);
    if (nextDigit >= 5) {
        combined += 1n;
    }

    return isNeg && combined !== 0n ? -combined : combined;
}

export function fromScaledBigInt(
    value: bigint,
    scale: number = INTERNAL_SCALE,
): string {
    const isNeg = value < 0n;
    const abs = isNeg ? -value : value;
    const divisor = 10n ** BigInt(scale);
    const intPart = abs / divisor;
    const fracPart = (abs % divisor).toString().padStart(scale, '0');
    const sign = isNeg && abs !== 0n ? '-' : '';

    return scale > 0 ? `${sign}${intPart.toString()}.${fracPart}` : `${sign}${intPart.toString()}`;
}

function divideAndRoundHalfUp(numerator: bigint, denominator: bigint): bigint {
    if (denominator === 0n) {
        return 0n;
    }

    const isNeg = (numerator < 0n) !== (denominator < 0n);
    const absNum = numerator < 0n ? -numerator : numerator;
    const absDen = denominator < 0n ? -denominator : denominator;

    const quotient = absNum / absDen;
    const remainder = absNum % absDen;
    const rounded = remainder * 2n >= absDen ? quotient + 1n : quotient;

    return isNeg && rounded !== 0n ? -rounded : rounded;
}

export function roundDecimal(value: DecimalInput, decimals: number = 2): string {
    const scaled = toScaledBigInt(value, INTERNAL_SCALE);
    const factor = 10n ** BigInt(INTERNAL_SCALE - decimals);
    const rounded = divideAndRoundHalfUp(scaled, factor);

    return fromScaledBigInt(rounded, decimals);
}

export function addDecimal(
    a: DecimalInput,
    b: DecimalInput,
    decimals: number = 2,
): string {
    const sum = toScaledBigInt(a, INTERNAL_SCALE) + toScaledBigInt(b, INTERNAL_SCALE);
    return roundDecimal(fromScaledBigInt(sum, INTERNAL_SCALE), decimals);
}

export function subDecimal(
    a: DecimalInput,
    b: DecimalInput,
    decimals: number = 2,
): string {
    const diff = toScaledBigInt(a, INTERNAL_SCALE) - toScaledBigInt(b, INTERNAL_SCALE);
    return roundDecimal(fromScaledBigInt(diff, INTERNAL_SCALE), decimals);
}

export function mulDecimal(
    a: DecimalInput,
    b: DecimalInput,
    decimals: number = 2,
): string {
    const prod = toScaledBigInt(a, INTERNAL_SCALE) * toScaledBigInt(b, INTERNAL_SCALE);
    const internalResult = divideAndRoundHalfUp(prod, SCALE_FACTOR);
    return roundDecimal(fromScaledBigInt(internalResult, INTERNAL_SCALE), decimals);
}

export function percentageOf(
    base: DecimalInput,
    percentRate: DecimalInput,
    decimals: number = 2,
): string {
    const baseScaled = toScaledBigInt(base, INTERNAL_SCALE);
    const rateScaled = toScaledBigInt(percentRate, INTERNAL_SCALE);
    const prod = baseScaled * rateScaled;
    const divided = divideAndRoundHalfUp(prod, SCALE_FACTOR * 100n);

    return roundDecimal(fromScaledBigInt(divided, INTERNAL_SCALE), decimals);
}

export function convertToEtb(
    amount: DecimalInput,
    exchangeRate: DecimalInput,
    decimals: number = 2,
): string {
    return mulDecimal(amount, exchangeRate, decimals);
}

export function compareDecimal(a: DecimalInput, b: DecimalInput): number {
    const left = toScaledBigInt(a, INTERNAL_SCALE);
    const right = toScaledBigInt(b, INTERNAL_SCALE);
    if (left < right) return -1;
    if (left > right) return 1;
    return 0;
}

export function formatDecimalMoney(
    value: DecimalInput,
    decimals: number = 2,
): string {
    const rounded = roundDecimal(value, decimals);
    const isNeg = rounded.startsWith('-');
    const unsigned = isNeg ? rounded.slice(1) : rounded;
    const [intPart = '0', fracPart = ''] = unsigned.split('.');
    const groupedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    return `${isNeg ? '-' : ''}${groupedInt}${decimals > 0 ? `.${fracPart}` : ''}`;
}
