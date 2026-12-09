/**
 * Formatting and reference ranges shared by every chart surface.
 *
 * Times are shown the way they are charted at the bedside — 24-hour, no
 * colon — so a documented time can be read back verbatim.
 */

export type VitalFlag = 'critical' | 'abnormal' | 'normal';

const pad = (value: number): string => value.toString().padStart(2, '0');

/** 24-hour clock time as charted, e.g. `1430`. */
export const chartTime = (iso: string | Date): string => {
    const date = iso instanceof Date ? iso : new Date(iso);

    return `${pad(date.getHours())}${pad(date.getMinutes())}`;
};

/** Calendar date, e.g. `08/14/2026`. */
export const chartDate = (iso: string | Date): string => {
    const date = iso instanceof Date ? iso : new Date(iso);

    return `${pad(date.getMonth() + 1)}/${pad(date.getDate())}/${date.getFullYear()}`;
};

/** Short date without the year, e.g. `08/14`. */
export const chartDateShort = (iso: string | Date): string => {
    const date = iso instanceof Date ? iso : new Date(iso);

    return `${pad(date.getMonth() + 1)}/${pad(date.getDate())}`;
};

/** Date and charted time together, e.g. `08/14 1430`. */
export const chartDateTime = (iso: string | Date): string =>
    `${chartDateShort(iso)} ${chartTime(iso)}`;

/** Weekday plus date, for the header clock, e.g. `Fri 14 Aug 2026`. */
export const chartLongDate = (date: Date): string =>
    date.toLocaleDateString('en-US', {
        weekday: 'short',
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });

/**
 * How long ago something happened, in the terms a handover uses — "14 minutes
 * ago", "3 days ago" — rather than an exact duration.
 */
export const sinceLabel = (iso: string | Date): string => {
    const date = iso instanceof Date ? iso : new Date(iso);
    const seconds = Math.floor((Date.now() - date.getTime()) / 1000);

    if (seconds < 60) {
        return 'Just now';
    }

    const units: Array<[label: string, seconds: number]> = [
        ['year', 31_536_000],
        ['month', 2_592_000],
        ['day', 86_400],
        ['hour', 3_600],
        ['minute', 60],
    ];

    for (const [label, unitSeconds] of units) {
        const value = Math.floor(seconds / unitSeconds);

        if (value >= 1) {
            return `${value} ${label}${value === 1 ? '' : 's'} ago`;
        }
    }

    return 'Just now';
};

/**
 * A duration in the form a handover uses — `6h 20m`, `2d 4h` — for saying how
 * far past due something is.
 */
export const durationLabel = (minutes: number): string => {
    // Callers may hand over a fractional value; a duration is never shown to
    // more precision than a whole minute.
    const whole = Math.max(Math.floor(minutes), 0);

    if (whole < 60) {
        return `${whole}m`;
    }

    const hours = Math.floor(whole / 60);

    if (hours < 24) {
        return `${hours}h ${whole % 60}m`;
    }

    return `${Math.floor(hours / 24)}d ${hours % 24}h`;
};

export const ageInYears = (birthDate: string): number => {
    const birth = new Date(birthDate);

    return Math.floor(
        (Date.now() - birth.getTime()) / (365.25 * 24 * 60 * 60 * 1000),
    );
};

/** Temperature is stored in tenths of a degree Fahrenheit. */
export const formatTemperature = (raw: number | null): string =>
    raw !== null ? (raw / 10).toFixed(1) : '—';

/** Height is stored in whole inches and charted as feet and inches, e.g. 5'6". */
export const formatHeight = (inches: number | null): string =>
    inches !== null ? `${Math.floor(inches / 12)}'${inches % 12}"` : '—';

/** Weight is stored in kilograms to one decimal place. */
export const formatWeight = (kilograms: number | null): string =>
    kilograms !== null ? Number(kilograms).toFixed(1) : '—';

export const formatBloodPressure = (
    systolic: number | null,
    diastolic: number | null,
): string => (systolic && diastolic ? `${systolic}/${diastolic}` : '—');

type Range = {
    /** Values outside this range are flagged for review. */
    normal: [number, number];
    /** Values outside this range are flagged as critical. */
    critical: [number, number];
};

/**
 * Adult reference ranges. Deliberately conservative — the flag is a prompt to
 * look, never a substitute for clinical judgement.
 *
 * @type {Record<string, Range>}
 */
const REFERENCE_RANGES: Record<string, Range> = {
    // Tenths of °F, matching storage.
    temperature: { normal: [970, 995], critical: [950, 1022] },
    heart_rate: { normal: [60, 100], critical: [40, 130] },
    resp: { normal: [12, 20], critical: [8, 30] },
    systolic: { normal: [90, 129], critical: [80, 180] },
    diastolic: { normal: [60, 84], critical: [50, 120] },
    sp02: { normal: [95, 100], critical: [90, 100] },
    glucose: { normal: [70, 140], critical: [54, 250] },
    pain: { normal: [0, 3], critical: [0, 6] },
};

export const vitalFlag = (
    measure: string,
    value: number | null | undefined,
): VitalFlag => {
    if (value === null || value === undefined || Number.isNaN(value)) {
        return 'normal';
    }

    const range = REFERENCE_RANGES[measure];

    if (!range) {
        return 'normal';
    }

    if (value < range.critical[0] || value > range.critical[1]) {
        return 'critical';
    }

    if (value < range.normal[0] || value > range.normal[1]) {
        return 'abnormal';
    }

    return 'normal';
};

/** Text colour for a charted value, matched to its flag. */
export const vitalFlagClass = (flag: VitalFlag): string => {
    if (flag === 'critical') {
        return 'text-destructive font-semibold';
    }

    if (flag === 'abnormal') {
        return 'text-warning font-semibold';
    }

    return 'text-foreground';
};

/** Screen-reader wording so a flag is never colour-only. */
export const vitalFlagLabel = (flag: VitalFlag): string | null => {
    if (flag === 'critical') {
        return 'Critical value';
    }

    if (flag === 'abnormal') {
        return 'Outside reference range';
    }

    return null;
};
