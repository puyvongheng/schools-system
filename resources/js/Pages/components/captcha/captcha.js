// utils/captcha.js
export class CAPTCHA {
  constructor({ width = 320, height = 120, quality = 'medium' } = {}) {
    this.width = width
    this.height = height
    this.quality = quality // low | medium | high
    this.answer = null
    this.fonts = ['Arial', 'Georgia', 'Verdana', 'Poppins', 'Inter']
    this.canvas = document.createElement('canvas')
    this.ctx = this.canvas.getContext('2d')
  }

  /** 🧮 Utility Functions **/
  randomInt(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min
  }

  randomColor(bright = 255) {
    const r = this.randomInt(0, bright)
    const g = this.randomInt(0, bright)
    const b = this.randomInt(0, bright)
    return `rgb(${r},${g},${b})`
  }

  setQuality(level) {
    this.quality = level
  }

  /** 🎨 Draw Gradient Background **/
  drawBackground() {
    const ctx = this.ctx
    const bg = ctx.createLinearGradient(0, 0, this.width, this.height)
    bg.addColorStop(0, this.randomColor(240))
    bg.addColorStop(1, this.randomColor(220))
    ctx.fillStyle = bg
    ctx.fillRect(0, 0, this.width, this.height)
  }

  /** 🔢 Generate & Draw Math Expression **/
  drawText(rotateAmount) {
    const ctx = this.ctx
    const a = this.randomInt(1, 9)
    const b = this.randomInt(1, 9)
    const ops = ['+', '-', '×']
    const op = ops[this.randomInt(0, ops.length - 1)]
    this.answer = op === '+' ? a + b : op === '-' ? a - b : a * b
    const text = `${a} ${op} ${b} = ?`

    const font = this.fonts[this.randomInt(0, this.fonts.length - 1)]
    const fontSize = this.height / 2 + this.randomInt(-4, 4)
    ctx.font = `bold ${fontSize}px ${font}`
    ctx.textAlign = 'center'
    ctx.textBaseline = 'middle'

    const grad = ctx.createLinearGradient(0, 0, this.width, 0)
    grad.addColorStop(0, this.randomColor(180))
    grad.addColorStop(1, this.randomColor(200))
    ctx.fillStyle = grad

    const rot = (Math.random() - 0.5) * rotateAmount
    ctx.save()
    ctx.translate(this.width / 2, this.height / 2)
    ctx.rotate(rot)
    ctx.fillText(text, 0, 0)
    ctx.restore()
  }

  /** 🌊 Optional Wave Distortion **/
  applyWaveDistortion(distortionAmplitude) {
    const ctx = this.ctx
    const imgData = ctx.getImageData(0, 0, this.width, this.height)
    const tmp = ctx.createImageData(this.width, this.height)
    const freq = 0.07

    for (let y = 0; y < this.height; y++) {
      const offsetX = Math.floor(distortionAmplitude * Math.sin(2 * Math.PI * y * freq))
      for (let x = 0; x < this.width; x++) {
        const nx = x + offsetX
        if (nx >= 0 && nx < this.width) {
          const i = (y * this.width + x) * 4
          const j = (y * this.width + nx) * 4
          tmp.data[j] = imgData.data[i]
          tmp.data[j + 1] = imgData.data[i + 1]
          tmp.data[j + 2] = imgData.data[i + 2]
          tmp.data[j + 3] = imgData.data[i + 3]
        }
      }
    }
    ctx.putImageData(tmp, 0, 0)
  }

  /** ⚡ Draw Cool Random Lines **/
  drawLines(noiseLevel) {
    const ctx = this.ctx
    for (let i = 0; i < noiseLevel; i++) {
      const type = Math.floor(Math.random() * 4)
      ctx.beginPath()
      ctx.lineWidth = Math.random() * 2 + 0.5
      const gradient = ctx.createLinearGradient(0, 0, this.width, this.height)
      gradient.addColorStop(0, this.randomColor(180))
      gradient.addColorStop(1, this.randomColor(240))
      ctx.strokeStyle = gradient
      if (type === 0) {
        // horizontal
        const y = this.randomInt(0, this.height)
        ctx.moveTo(0, y)
        ctx.lineTo(this.width, y)
      } else if (type === 1) {
        // vertical
        const x = this.randomInt(0, this.width)
        ctx.moveTo(x, 0)
        ctx.lineTo(x, this.height)
      } else if (type === 2) {
        // diagonal ↘
        ctx.moveTo(0, this.randomInt(0, this.height))
        ctx.lineTo(this.width, this.randomInt(0, this.height))
      } else {
        // diagonal ↙
        ctx.moveTo(this.randomInt(0, this.width), 0)
        ctx.lineTo(this.randomInt(0, this.width), this.height)
      }
      ctx.stroke()
    }
  }

  /** ✨ Draw Random Dots **/
  drawDots(dotCount) {
    const ctx = this.ctx
    for (let i = 0; i < dotCount; i++) {
      ctx.fillStyle = this.randomColor(150)
      ctx.beginPath()
      ctx.arc(
        this.randomInt(0, this.width),
        this.randomInt(0, this.height),
        Math.random() * 3 + 1,
        0,
        Math.PI * 2
      )
      ctx.fill()
    }
  }

  /** 🚀 Main Generate Function **/
  generate() {
    const q = this.quality
    const noiseLevel = q === 'low' ? 3 : q === 'medium' ? 8 : 15
    const rotateAmount = q === 'low' ? 0.07 : q === 'medium' ? 0.2 : 0.4
    const distortionAmplitude = q === 'low' ? 0 : q === 'medium' ? 4 : 6
    const dotCount = q === 'low' ? 15 : q === 'medium' ? 40 : 80

    this.canvas.width = this.width
    this.canvas.height = this.height

    this.drawBackground()
    this.drawText(rotateAmount)

    if (q !== 'low') this.applyWaveDistortion(distortionAmplitude)
    this.drawLines(noiseLevel)
    this.drawDots(dotCount)

    return this.canvas.toDataURL('image/png')
  }

  /** ✅ Verify Function **/
  verify(input) {
    return parseInt(input) === this.answer
  }
}
