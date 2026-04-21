export class OptimizeImage {
  /**
   * @param {Object} options
   *  - maxWidth (px)
   *  - maxHeight (px)
   *  - quality (0–1)
   *  - namePrefix (string)
   *  - aspectRatio (ឧ. "1:1", "3:4", "1080x720", "4cmx3cm")
   *  - dpi (default: 96)
   *  - cropMode: "center" | "top" | "bottom" | "left" | "right"
   *  - crop (boolean) 🆕 true = crop image, false = no crop
   *  - outputFormat: "image/webp" | "image/jpeg" | "image/png"
   */
  constructor(options = {}) {
    this.maxWidth = options.maxWidth || 800;
    this.maxHeight = options.maxHeight || 800;
    this.quality = options.quality || 0.8;
    this.namePrefix = options.namePrefix || 'img';
    this.aspectRatio = options.aspectRatio || null;
    this.dpi = options.dpi || 96;
    this.cropMode = options.cropMode || 'center';
    this.crop = options.crop !== undefined ? options.crop : false;
    this.onProgress = options.onProgress || (() => {});
    this.outputFormat = options.outputFormat || 'image/webp'; // ✅ default webp
  }

  /** Convert cm to px */
  cmToPx(cm) {
    return (cm / 2.54) * this.dpi;
  }

  /** Parse aspect ratio or fixed size */
  parseAspect(aspect) {
    if (!aspect) return null;

    // Case 1: "1080x720"
    if (aspect.toLowerCase().includes('x') && !aspect.includes(':')) {
      const [w, h] = aspect
        .toLowerCase()
        .split('x')
        .map(v =>
          v.includes('cm') ? this.cmToPx(parseFloat(v)) : parseFloat(v)
        );
      return { width: w, height: h, ratio: w / h };
    }

    // Case 2: "1:1" or "3:4"
    if (aspect.includes(':')) {
      const [w, h] = aspect.split(':').map(Number);
      return { width: null, height: null, ratio: w / h };
    }

    return null;
  }

  /** Optimize (with or without crop) */
  async optimize(file) {
    return new Promise((resolve, reject) => {
      if (!file.type.startsWith('image/'))
        return reject(new Error('Not an image file'));

      const img = new Image();
      const url = URL.createObjectURL(file);

      img.onload = () => {
        let { width, height } = img;

        // Default crop area = full image
        let cropX = 0,
          cropY = 0,
          cropWidth = width,
          cropHeight = height;

        const parsed = this.parseAspect(this.aspectRatio);

        // 🟩 Only crop if this.crop === true
        if (this.crop && parsed) {
          if (parsed.width && parsed.height) {
            // Fixed size crop
            const ratio = parsed.width / parsed.height;
            const current = width / height;
            if (current > ratio) {
              cropWidth = height * ratio;
              cropX = (width - cropWidth) / 2;
            } else {
              cropHeight = width / ratio;
              cropY = (height - cropHeight) / 2;
            }
          } else if (parsed.ratio) {
            // Ratio crop (1:1, 3:4, etc.)
            const targetAspect = parsed.ratio;
            const currentAspect = width / height;
            if (currentAspect > targetAspect) {
              cropWidth = height * targetAspect;
              cropX = (width - cropWidth) / 2;
            } else if (currentAspect < targetAspect) {
              cropHeight = width / targetAspect;
              cropY = (height - cropHeight) / 2;
            }
          }
        }

        // 🟨 Resize to final dimensions
        let outputWidth = this.maxWidth;
        let outputHeight = (cropHeight / cropWidth) * this.maxWidth;

        if (outputHeight > this.maxHeight) {
          outputHeight = this.maxHeight;
          outputWidth = (cropWidth / cropHeight) * this.maxHeight;
        }

        // If no crop and original is smaller → don't upscale
        if (!this.crop && width < this.maxWidth && height < this.maxHeight) {
          outputWidth = width;
          outputHeight = height;
        }

        const canvas = document.createElement('canvas');
        canvas.width = outputWidth;
        canvas.height = outputHeight;
        const ctx = canvas.getContext('2d');

        ctx.drawImage(
          img,
          cropX,
          cropY,
          cropWidth,
          cropHeight,
          0,
          0,
          outputWidth,
          outputHeight
        );

        this.onProgress(50);

        // Determine extension
        const extension = this.outputFormat.split('/')[1] || 'webp';

        canvas.toBlob(
          blob => {
            if (!blob) return reject(new Error('Canvas empty'));
            const timestamp = Date.now();
            const optimizedFile = new File(
              [blob],
              `${this.namePrefix}_${timestamp}.${extension}`,
              {
                type: this.outputFormat,
                lastModified: Date.now()
              }
            );
            this.onProgress(100);
            URL.revokeObjectURL(url);
            resolve(optimizedFile);
          },
          this.outputFormat,
          this.quality
        );
      };

      img.onerror = err => {
        URL.revokeObjectURL(url);
        reject(err);
      };

      img.src = url;
    });
  }
}

