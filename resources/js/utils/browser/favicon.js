// State variables to prevent reloading image/canvas every time
let cachedImg = null;
let cachedCanvas = null;
let cachedCtx = null;
let lastCount = null;
let isImageLoading = false;

// Configuration defaults
const DEFAULT_OPTIONS = {
    src: "img/logo/logo.png",
    badgeColor: "#30B0FF", // iOS Red
    textColor: "#ffffff",
    strokeColor: "#ffffff", // Border around badge
    maxCount: 99, // cutoff (e.g., 99+)
    position: "bottom-right" // or "top-right"
};

export function setFaviconBadge(count, options = {}) {
    const config = { ...DEFAULT_OPTIONS, ...options };
    const favicon = document.querySelector("link[rel='icon']") || document.querySelector("link[rel='shortcut icon']");

    if (!favicon) return;

    // optimization: don't redraw if count hasn't changed
    if (count === lastCount) return;
    lastCount = count;

    // 1. CLEAR BADGE (Count <= 0)
    if (count <= 0) {
        favicon.href = config.src;
        return;
    }

    // 2. INITIALIZE CANVAS (Run once)
    if (!cachedCanvas) {
        cachedCanvas = document.createElement("canvas");
        cachedCanvas.width = 64; // Standard high-dpi favicon size
        cachedCanvas.height = 64;
        cachedCtx = cachedCanvas.getContext("2d", { willReadFrequently: true });
    }

    // 3. LOAD IMAGE (Run once)
    if (!cachedImg) {
        if (isImageLoading) return; // Prevent double loading
        isImageLoading = true;
        
        const img = new Image();
        img.crossOrigin = "anonymous"; // Fix CORS issues
        img.src = config.src;
        
        img.onload = () => {
            cachedImg = img;
            isImageLoading = false;
            // Force a redraw now that image is ready
            lastCount = null; 
            setFaviconBadge(count, options); 
        };
        return;
    }

    // 4. DRAWING LOGIC
    const ctx = cachedCtx;
    const size = cachedCanvas.width;
    
    // Clear canvas
    ctx.clearRect(0, 0, size, size);

    // Draw Logo
    ctx.drawImage(cachedImg, 0, 0, size, size);

    // Prepare Badge Text
    const label = count > config.maxCount ? `${config.maxCount}+` : count.toString();
    
    // Dynamic Badge Size & Position
    ctx.font = "bold 24px -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
    const textMetrics = ctx.measureText(label);
    const badgeWidth = Math.max(24, textMetrics.width + 10); // Min width for circles
    const badgeHeight = 24;
    
    // Calculate Position (Bottom-Right default)
    let x = size - badgeWidth + 2; // +2 for border bleed
    let y = size - badgeHeight + 2; 

    if(config.position === 'top-right') {
        y = -2;
    }

    // Draw Badge Background (The Pill Shape)
    ctx.beginPath();
    // Rounded rectangle logic
    const radius = badgeHeight / 2;
    ctx.roundRect(x - 4, y - 4, badgeWidth, badgeHeight, radius);
    
    // Draw Stroke (White border to pop against logo)
    ctx.lineWidth = 4;
    ctx.strokeStyle = config.strokeColor;
    ctx.stroke();

    // Fill Badge
    ctx.fillStyle = config.badgeColor;
    ctx.fill();

    // Draw Text
    ctx.fillStyle = config.textColor;
    ctx.textAlign = "center";
    ctx.textBaseline = "middle";
    // Center text exactly in the badge
    ctx.fillText(label, x - 4 + (badgeWidth / 2), y - 4 + (badgeHeight / 2) + 2); // +2 for visual alignment

    // 5. UPDATE FAVICON
    favicon.href = cachedCanvas.toDataURL("image/png");
}
