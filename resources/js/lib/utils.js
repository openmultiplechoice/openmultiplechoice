/**
 * Scrolls an element to the center of its scrollable container without
 * changing page scroll.
 * @param {HTMLElement} element - The element to scroll into view.
 * @param behavior - The scroll behavior as defined by the scrollTo function. Default is 'smooth'.
 */
export function scrollToCenter(element, behavior = 'smooth') {
    if (!element) return;
    const container = element.closest('.overflow-scroll');
    if (!container) return;

    const elementRect = element.getBoundingClientRect();
    const containerRect = container.getBoundingClientRect();
    const scrollTop = container.scrollTop + elementRect.top - containerRect.top
        - (container.clientHeight - element.offsetHeight) / 2;

    container.scrollTo({ top: Math.max(0, scrollTop), behavior: behavior });
}

/**
 * Compare function to sort objects (e.g. subjects or modules) by their name.
 * @param {{name: string}} a
 * @param {{name: string}} b
 */
export function compareByName(a, b) {
    // To make the list sorted by name in Chromium-based browsers, we need
    // to return -1 / 0 / 1 instead of true / false based on the comparison
    // of two entries. See https://issues.chromium.org/issues/42200309
    if (a.name > b.name) return 1;
    if (a.name < b.name) return -1;
    return 0;
}
