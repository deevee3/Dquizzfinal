import { type ClassValue, clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

/**
 * Decode the HTML entities Laravel's paginator emits in link labels
 * (`&laquo; Previous`, `Next &raquo;`) so labels can be rendered as plain
 * text instead of injected HTML. Only these known entities are decoded;
 * anything else in a label renders inert as text — nothing here is ever
 * parsed as HTML.
 */
export function decodePaginationLabel(label: string): string {
    return label.replaceAll('&laquo;', '«').replaceAll('&raquo;', '»').replaceAll('&hellip;', '…').replaceAll('&amp;', '&');
}
