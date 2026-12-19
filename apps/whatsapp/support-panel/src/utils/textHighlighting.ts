/**
 * src/utils/textHighlighting.ts
 *
 * Utility functions for highlighting search terms in text
 * - highlightText: returns an HTML string with <mark class="search-highlight">...</mark>
 * - textMatchesQuery: boolean test whether text matches the query
 */

interface HighlightOptions {
  searchQuery: string;
  caseSensitive?: boolean;
  wholeWord?: boolean;
}

/**
 * Escape HTML special characters in a string to prevent XSS and broken HTML.
 */
function escapeHtml(str: string): string {
  const entityMap: Record<string, string> = {
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  };
  return str.replace(/[&<>"']/g, (s) => entityMap[s]);
}

/**
 * Escape a string for safe use inside a RegExp
 */
function escapeRegex(str: string): string {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/**
 * Highlights search terms in text with HTML markup
 * @param text - The text to highlight
 * @param options - Highlighting options
 * @returns HTML string with highlighted terms (HTML-escaped except <mark> wrappers)
 */
export function highlightText(text: string, options: HighlightOptions): string {
  if (!text || !options.searchQuery?.trim()) {
    // Always return escaped text to be safe if used in HTML contexts
    return escapeHtml(text ?? '');
  }

  const { searchQuery, caseSensitive = false, wholeWord = false } = options;

  // Escape the original text to avoid HTML injection
  const escapedText = escapeHtml(text);

  // Build a safe regex from the query
  const safeQuery = escapeRegex(searchQuery);
  const boundary = wholeWord ? '\\b' : '';
  const flags = caseSensitive ? 'g' : 'gi';

  // Note: We run the regex against the escapedText. Most user search queries are plain text
  // (letters/digits) and will match fine in escapedText. This keeps the original casing
  // inside the replacement (match => replace with <mark>match</mark>).
  const regex = new RegExp(`${boundary}${safeQuery}${boundary}`, flags);

  // Replace matches with marked HTML while preserving original matched text
  const highlighted = escapedText.replace(regex, (match) => {
    return `<mark class="search-highlight">${match}</mark>`;
  });

  return highlighted;
}

/**
 * Checks if text contains search query with advanced matching
 * @param text - The text to search in
 * @param searchQuery - The search query
 * @param caseSensitive - Whether to match case sensitively
 * @param wholeWord - Whether to match whole words only
 * @returns boolean indicating if text matches
 */
export function textMatchesQuery(
  text: string,
  searchQuery: string,
  caseSensitive = false,
  wholeWord = false
): boolean {
  if (!text || !searchQuery?.trim()) return false;

  const safeQuery = escapeRegex(searchQuery);
  const boundary = wholeWord ? '\\b' : '';
  const flags = caseSensitive ? '' : 'i';

  const regex = new RegExp(`${boundary}${safeQuery}${boundary}`, flags);
  return regex.test(text);
}
