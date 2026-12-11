/**
 * Antigravity - Scanner QR Mandiri (Zero CDN)
 * Mendukung BarcodeDetector native (Chrome/Android/Edge) dan jsQR fallback (iOS Safari/Firefox)
 */
class QrCameraScanner {
	constructor(options = {}) {
		this.video = options.video || null;
		this.canvas = document.createElement('canvas');
		this.ctx = this.canvas.getContext('2d', { willReadFrequently: true });
		this.onScan = options.onScan || function() {};
		this.onError = options.onError || function() {};
		this.facingMode = options.facingMode || 'environment';
		this.stream = null;
		this.animationFrameId = null;
		this.isActive = false;
		this.isPaused = false;
		this.barcodeDetector = null;

		if ('BarcodeDetector' in window) {
			try {
				this.barcodeDetector = new BarcodeDetector({ formats: ['qr_code'] });
			} catch (e) {
				this.barcodeDetector = null;
			}
		}
	}

	async start(customFacingMode) {
		if (this.isActive) {
			this.stop();
		}

		if (customFacingMode) {
			this.facingMode = customFacingMode;
		}

		// Cek ketersediaan getUserMedia
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
			this.onError(new Error('Kamera tidak didukung pada browser ini atau halaman belum menggunakan HTTPS.'));
			return;
		}

		try {
			// Prioritaskan kamera yang dipilih (environment atau user)
			const constraints = {
				audio: false,
				video: {
					facingMode: { ideal: this.facingMode },
					width: { ideal: 1280 },
					height: { ideal: 720 }
				}
			};

			this.stream = await navigator.mediaDevices.getUserMedia(constraints);
			if (this.video) {
				this.video.srcObject = this.stream;
				this.video.setAttribute('playsinline', 'true'); // Wajib untuk iOS Safari
				await this.video.play();
			}

			this.isActive = true;
			this.isPaused = false;
			this._scanLoop();
		} catch (err) {
			this.stop();
			this.onError(err);
		}
	}

	async switchCamera() {
		this.facingMode = (this.facingMode === 'environment') ? 'user' : 'environment';
		this.stop();
		await this.start();
	}

	stop() {
		this.isActive = false;
		this.isPaused = false;

		if (this.animationFrameId) {
			cancelAnimationFrame(this.animationFrameId);
			this.animationFrameId = null;
		}

		if (this.stream) {
			this.stream.getTracks().forEach(track => {
				track.stop();
			});
			this.stream = null;
		}

		if (this.video) {
			this.video.srcObject = null;
		}
	}

	pause() {
		this.isPaused = true;
	}

	resume() {
		this.isPaused = false;
	}

	async _scanLoop() {
		if (!this.isActive) return;

		if (!this.isPaused && this.video && this.video.readyState === this.video.HAVE_ENOUGH_DATA) {
			try {
				let qrResult = null;

				// 1. Metode Utama: BarcodeDetector API (Performa Tinggi & Native)
				if (this.barcodeDetector) {
					try {
						const barcodes = await this.barcodeDetector.detect(this.video);
						if (barcodes && barcodes.length > 0) {
							qrResult = barcodes[0].rawValue;
						}
					} catch (detErr) {
						// Fallback jika deteksi native gagal
					}
				}

				// 2. Metode Cadangan: jsQR via Canvas Frame
				if (!qrResult && typeof jsQR === 'function') {
					this.canvas.width = this.video.videoWidth;
					this.canvas.height = this.video.videoHeight;
					this.ctx.drawImage(this.video, 0, 0, this.canvas.width, this.canvas.height);
					const imageData = this.ctx.getImageData(0, 0, this.canvas.width, this.canvas.height);
					const code = jsQR(imageData.data, imageData.width, imageData.height, {
						inversionAttempts: "dontInvert"
					});
					if (code && code.data) {
						qrResult = code.data;
					}
				}

				if (qrResult) {
					this.pause();
					this.onScan(qrResult.trim());
				}
			} catch (scanErr) {
				console.warn('Pindai frame dilewati:', scanErr);
			}
		}

		if (this.isActive) {
			this.animationFrameId = requestAnimationFrame(() => this._scanLoop());
		}
	}
}

window.QrCameraScanner = QrCameraScanner;

