/**
 * Colour coding for the indicators a nurse scans first: how the patient is
 * doing, and what precautions the room is on.
 */

const CHIP =
    'inline-flex items-center rounded-sm px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-[0.08em] ring-1';

export const statusBadgeClass = (status: string | null | undefined): string => {
    const value = (status ?? '').toLowerCase();

    if (value.includes('critical')) {
        return `${CHIP} bg-destructive/10 text-destructive ring-destructive/30`;
    }

    if (value.includes('fair') || value.includes('guarded')) {
        return `${CHIP} bg-warning/10 text-warning ring-warning/30`;
    }

    if (value.includes('stable') || value.includes('good')) {
        return `${CHIP} bg-success/10 text-success ring-success/30`;
    }

    return `${CHIP} bg-muted text-muted-foreground ring-border`;
};

export const isolationBadgeClass = (
    isolation: string | null | undefined,
): string => {
    const value = (isolation ?? '').toLowerCase();

    if (value === '' || value === 'none' || value === 'standard') {
        return `${CHIP} bg-muted text-muted-foreground ring-border`;
    }

    if (value.includes('airborne')) {
        return `${CHIP} bg-destructive/10 text-destructive ring-destructive/30`;
    }

    if (value.includes('droplet')) {
        return `${CHIP} bg-warning/10 text-warning ring-warning/30`;
    }

    if (value.includes('contact')) {
        return `${CHIP} bg-info/10 text-info ring-info/30`;
    }

    return `${CHIP} bg-accent text-accent-foreground ring-border`;
};

/**
 * The colour bar that runs down the left edge of a census row and the patient
 * banner — the digital stand-in for the coloured tab on a chart binder.
 */
export const acuityBarClass = (status: string | null | undefined): string => {
    const value = (status ?? '').toLowerCase();

    if (value.includes('critical')) {
        return 'bg-destructive';
    }

    if (value.includes('fair') || value.includes('guarded')) {
        return 'bg-warning';
    }

    if (value.includes('stable') || value.includes('good')) {
        return 'bg-success';
    }

    return 'bg-border';
};

/** True when precautions beyond standard are in force. */
export const hasPrecautions = (
    isolation: string | null | undefined,
): boolean => {
    const value = (isolation ?? '').toLowerCase().trim();

    return value !== '' && value !== 'none' && value !== 'standard';
};
