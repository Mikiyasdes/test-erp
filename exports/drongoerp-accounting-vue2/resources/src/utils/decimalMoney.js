/**
 * Fixed-point arbitrary-precision decimal arithmetic using native BigInt.
 * Direct Vue 2 / ES2018-safe port of MiniBiz resources/js/lib/decimalMoney.ts
 * (Avoids literal bigint suffixes so Laravel Mix 6 + Node 14 builds cleanly.)
 */

var INTERNAL_SCALE = 8;
var ZERO = BigInt(0);
var ONE = BigInt(1);
var TWO = BigInt(2);
var FIVE = BigInt(5);
var TEN = BigInt(10);
var HUNDRED = BigInt(100);

function powTen(exp) {
    var result = ONE;
    for (var i = 0; i < exp; i++) {
        result = result * TEN;
    }
    return result;
}

var SCALE_FACTOR = powTen(INTERNAL_SCALE);

function padEndStr(str, targetLen, ch) {
    var s = String(str);
    while (s.length < targetLen) {
        s += ch;
    }
    return s;
}

function padStartStr(str, targetLen, ch) {
    var s = String(str);
    while (s.length < targetLen) {
        s = ch + s;
    }
    return s;
}

function normalizeInput(value) {
    if (value === null || value === undefined || value === '') {
        return '0';
    }

    var raw = String(value).trim().replace(/,/g, '');
    if (raw === '' || raw === '-' || raw === '+') {
        return '0';
    }

    if (/^[+-]?\d+(\.\d+)?[eE][+-]?\d+$/.test(raw)) {
        var parsed = Number(raw);
        return Number.isFinite(parsed) ? parsed.toFixed(INTERNAL_SCALE) : '0';
    }

    var match = raw.match(/^([+-])?(\d*)(?:\.(\d*))?$/);
    if (!match) {
        return '0';
    }

    var sign = match[1] === '-' ? '-' : '';
    var intPart = match[2] || '0';
    var fracPart = match[3] || '';

    return sign + intPart + '.' + fracPart;
}

export function toScaledBigInt(value, scale) {
    if (scale === undefined) scale = INTERNAL_SCALE;
    var normalized = normalizeInput(value);
    var isNeg = normalized.indexOf('-') === 0;
    var unsigned = isNeg ? normalized.slice(1) : normalized;
    var parts = unsigned.split('.');
    var intPart = parts[0] || '0';
    var fracPart = parts[1] || '';

    var padded = padEndStr(fracPart, scale + 1, '0');
    var mainFrac = padded.slice(0, scale);
    var nextDigit = Number(padded.charAt(scale) || '0');

    var combined = BigInt(intPart + mainFrac);
    if (nextDigit >= 5) {
        combined = combined + ONE;
    }

    return isNeg && combined !== ZERO ? -combined : combined;
}

export function fromScaledBigInt(value, scale) {
    if (scale === undefined) scale = INTERNAL_SCALE;
    var isNeg = value < ZERO;
    var abs = isNeg ? -value : value;
    var divisor = powTen(scale);
    var intPart = abs / divisor;
    var fracPart = padStartStr((abs % divisor).toString(), scale, '0');
    var sign = isNeg && abs !== ZERO ? '-' : '';

    return scale > 0
        ? sign + intPart.toString() + '.' + fracPart
        : sign + intPart.toString();
}

function divideAndRoundHalfUp(numerator, denominator) {
    if (denominator === ZERO) {
        return ZERO;
    }

    var isNeg = (numerator < ZERO) !== (denominator < ZERO);
    var absNum = numerator < ZERO ? -numerator : numerator;
    var absDen = denominator < ZERO ? -denominator : denominator;

    var quotient = absNum / absDen;
    var remainder = absNum % absDen;
    var rounded = remainder * TWO >= absDen ? quotient + ONE : quotient;

    return isNeg && rounded !== ZERO ? -rounded : rounded;
}

export function roundDecimal(value, decimals) {
    if (decimals === undefined) decimals = 2;
    var scaled = toScaledBigInt(value, INTERNAL_SCALE);
    var factor = powTen(INTERNAL_SCALE - decimals);
    var rounded = divideAndRoundHalfUp(scaled, factor);

    return fromScaledBigInt(rounded, decimals);
}

export function addDecimal(a, b, decimals) {
    if (decimals === undefined) decimals = 2;
    var sum = toScaledBigInt(a, INTERNAL_SCALE) + toScaledBigInt(b, INTERNAL_SCALE);
    return roundDecimal(fromScaledBigInt(sum, INTERNAL_SCALE), decimals);
}

export function subDecimal(a, b, decimals) {
    if (decimals === undefined) decimals = 2;
    var diff = toScaledBigInt(a, INTERNAL_SCALE) - toScaledBigInt(b, INTERNAL_SCALE);
    return roundDecimal(fromScaledBigInt(diff, INTERNAL_SCALE), decimals);
}

export function mulDecimal(a, b, decimals) {
    if (decimals === undefined) decimals = 2;
    var prod = toScaledBigInt(a, INTERNAL_SCALE) * toScaledBigInt(b, INTERNAL_SCALE);
    var internalResult = divideAndRoundHalfUp(prod, SCALE_FACTOR);
    return roundDecimal(fromScaledBigInt(internalResult, INTERNAL_SCALE), decimals);
}

export function percentageOf(base, percentRate, decimals) {
    if (decimals === undefined) decimals = 2;
    var baseScaled = toScaledBigInt(base, INTERNAL_SCALE);
    var rateScaled = toScaledBigInt(percentRate, INTERNAL_SCALE);
    var prod = baseScaled * rateScaled;
    var divided = divideAndRoundHalfUp(prod, SCALE_FACTOR * HUNDRED);

    return roundDecimal(fromScaledBigInt(divided, INTERNAL_SCALE), decimals);
}

export function convertToEtb(amount, exchangeRate, decimals) {
    if (decimals === undefined) decimals = 2;
    return mulDecimal(amount, exchangeRate, decimals);
}

export function compareDecimal(a, b) {
    var left = toScaledBigInt(a, INTERNAL_SCALE);
    var right = toScaledBigInt(b, INTERNAL_SCALE);
    if (left < right) return -1;
    if (left > right) return 1;
    return 0;
}

export function formatDecimalMoney(value, decimals) {
    if (decimals === undefined) decimals = 2;
    var rounded = roundDecimal(value, decimals);
    var isNeg = rounded.indexOf('-') === 0;
    var unsigned = isNeg ? rounded.slice(1) : rounded;
    var parts = unsigned.split('.');
    var intPart = parts[0] || '0';
    var fracPart = parts[1] || '';
    var groupedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    return (isNeg ? '-' : '') + groupedInt + (decimals > 0 ? '.' + fracPart : '');
}
