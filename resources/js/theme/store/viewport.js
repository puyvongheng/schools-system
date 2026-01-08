/**
 * Set the viewport meta tag for Desktop or Mobile mode
 * @param {boolean} isDesktopMode - true for desktop, false for mobile
 */
export function setViewportMode(isDesktopMode) {
    // Save to localStorage
    localStorage.setItem('viewportMode', isDesktopMode ? 'desktop' : 'mobile');

    let viewportMeta = document.querySelector('meta[name="viewport"]');

    if (!viewportMeta) {
        viewportMeta = document.createElement('meta');
        viewportMeta.name = 'viewport';
        document.head.appendChild(viewportMeta);
    }

    if (isDesktopMode) {
        viewportMeta.setAttribute('content', 'width=1200');
    } else {
        viewportMeta.setAttribute('content', 'width=device-width, initial-scale=1');
    }
}

/**
 * Load the last saved viewport mode from localStorage
 * @returns {boolean} true if desktop, false if mobile
 */
export function loadViewportMode() {
    const saved = localStorage.getItem('viewportMode');
    return saved === 'desktop'; // default to mobile if not set
}
