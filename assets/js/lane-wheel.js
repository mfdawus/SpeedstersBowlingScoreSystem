/**
 * VipersVenomsBowlingSystem - LaneSpinWheel
 * Reusable high-DPI canvas spin-a-wheel for server-authoritative lane voting.
 */
(function (global) {
  'use strict';

  const PALETTE = [
    { fill: '#7C3AED', text: '#FFFFFF' },
    { fill: '#F1F5F9', text: '#0F172A' },
    { fill: '#A78BFA', text: '#FFFFFF' },
    { fill: '#E2E8F0', text: '#0F172A' }
  ];

  class LaneSpinWheel {
    constructor(containerEl, options = {}) {
      this.container = typeof containerEl === 'string'
        ? document.querySelector(containerEl)
        : containerEl;
      this.size = options.size || 272;
      this.lanes = [];
      this.angle = 0; // radians, 0 = 3 o'clock; pointer is at -PI/2 (12 o'clock)
      this.isSpinning = false;
      this._rafId = null;

      if (this.container) {
        this._buildDOM();
      }
    }

    _buildDOM() {
      this.container.innerHTML = '';
      this.container.classList.add('vv-wheel-wrap');

      const stage = document.createElement('div');
      stage.style.position = 'relative';
      stage.style.width = this.size + 'px';
      stage.style.height = this.size + 'px';
      stage.style.margin = '0 auto';

      // Top pointer
      const pointer = document.createElement('div');
      pointer.setAttribute('aria-hidden', 'true');
      pointer.style.position = 'absolute';
      pointer.style.top = '-8px';
      pointer.style.left = '50%';
      pointer.style.transform = 'translateX(-50%)';
      pointer.style.width = '0';
      pointer.style.height = '0';
      pointer.style.borderLeft = '10px solid transparent';
      pointer.style.borderRight = '10px solid transparent';
      pointer.style.borderTop = '18px solid #0F172A';
      pointer.style.zIndex = '3';
      pointer.style.filter = 'drop-shadow(0 2px 2px rgba(15, 23, 42, 0.25))';

      this.canvas = document.createElement('canvas');
      const dpr = global.devicePixelRatio || 1;
      this.canvas.width = this.size * dpr;
      this.canvas.height = this.size * dpr;
      this.canvas.style.width = this.size + 'px';
      this.canvas.style.height = this.size + 'px';
      this.canvas.style.display = 'block';
      this.ctx = this.canvas.getContext('2d');
      this.ctx.scale(dpr, dpr);

      stage.appendChild(pointer);
      stage.appendChild(this.canvas);
      this.container.appendChild(stage);
    }

    setLanes(lanes) {
      if (!Array.isArray(lanes) || lanes.length === 0) {
        this.lanes = [];
      } else {
        this.lanes = lanes.map(item => {
          if (typeof item === 'number' || typeof item === 'string') {
            return { lane_number: Number(item), available: true };
          }
          return {
            lane_number: Number(item.lane_number),
            available: item.remaining === undefined ? true : Number(item.remaining) > 0
          };
        });
      }
      this.draw();
    }

    draw() {
      if (!this.ctx) return;
      const ctx = this.ctx;
      const size = this.size;
      const cx = size / 2;
      const cy = size / 2;
      const radius = (size / 2) - 10;

      ctx.clearRect(0, 0, size, size);

      if (this.lanes.length === 0) {
        ctx.beginPath();
        ctx.arc(cx, cy, radius, 0, Math.PI * 2);
        ctx.fillStyle = '#F8FAFC';
        ctx.fill();
        ctx.lineWidth = 2;
        ctx.strokeStyle = '#CBD5E1';
        ctx.stroke();

        ctx.fillStyle = '#64748B';
        ctx.font = '500 13px system-ui, -apple-system, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('No lanes available', cx, cy);
        return;
      }

      const sliceCount = this.lanes.length;
      const sliceAngle = (Math.PI * 2) / sliceCount;

      // Outer rim
      ctx.beginPath();
      ctx.arc(cx, cy, radius + 4, 0, Math.PI * 2);
      ctx.fillStyle = '#1E293B';
      ctx.fill();

      for (let i = 0; i < sliceCount; i++) {
        const lane = this.lanes[i];
        const start = this.angle + i * sliceAngle;
        const end = start + sliceAngle;
        const color = lane.available
          ? PALETTE[i % PALETTE.length]
          : { fill: '#CBD5E1', text: '#64748B' };

        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.arc(cx, cy, radius, start, end);
        ctx.closePath();
        ctx.fillStyle = color.fill;
        ctx.fill();

        ctx.lineWidth = 1.5;
        ctx.strokeStyle = '#FFFFFF';
        ctx.stroke();

        // Label
        ctx.save();
        ctx.translate(cx, cy);
        ctx.rotate(start + sliceAngle / 2);
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = color.text;
        ctx.font = sliceCount > 10
          ? '600 12px system-ui, -apple-system, sans-serif'
          : '600 14px system-ui, -apple-system, sans-serif';
        const label = 'Lane ' + lane.lane_number;
        ctx.fillText(label, radius - 16, 0);
        ctx.restore();
      }

      // Center hub
      ctx.beginPath();
      ctx.arc(cx, cy, 22, 0, Math.PI * 2);
      ctx.fillStyle = '#FFFFFF';
      ctx.fill();
      ctx.lineWidth = 3;
      ctx.strokeStyle = '#1E293B';
      ctx.stroke();

      ctx.beginPath();
      ctx.arc(cx, cy, 7, 0, Math.PI * 2);
      ctx.fillStyle = '#7C3AED';
      ctx.fill();
    }

    spinToLane(targetLaneNumber, durationMs = 3400) {
      return new Promise(resolve => {
        if (!this.lanes.length) {
          resolve(false);
          return;
        }

        const idx = this.lanes.findIndex(l => l.lane_number === Number(targetLaneNumber));
        if (idx === -1) {
          resolve(false);
          return;
        }

        if (this._rafId) {
          cancelAnimationFrame(this._rafId);
        }

        this.isSpinning = true;
        const sliceCount = this.lanes.length;
        const sliceAngle = (Math.PI * 2) / sliceCount;

        // Pointer is at -PI / 2 (12 o'clock).
        // We want angle + (idx + 0.5) * sliceAngle ≡ -PI/2 (mod 2PI),
        // with a small safe jitter within +/- 25% of the slice width.
        const jitter = (Math.random() - 0.5) * sliceAngle * 0.5;
        const desiredBase = -Math.PI / 2 - (idx + 0.5) * sliceAngle + jitter;
        const twoPi = Math.PI * 2;
        const currentMod = ((this.angle % twoPi) + twoPi) % twoPi;
        const desiredMod = ((desiredBase % twoPi) + twoPi) % twoPi;
        let delta = desiredMod - currentMod;
        if (delta < 0) delta += twoPi;

        const extraSpins = 5 * twoPi;
        const startAngle = this.angle;
        const totalDelta = extraSpins + delta;
        const startTime = performance.now();

        const tick = now => {
          const elapsed = now - startTime;
          const t = Math.min(1, elapsed / durationMs);
          // Smooth cubic-out deceleration
          const eased = 1 - Math.pow(1 - t, 3);
          this.angle = startAngle + totalDelta * eased;
          this.draw();

          if (t < 1) {
            this._rafId = requestAnimationFrame(tick);
          } else {
            this.isSpinning = false;
            this._rafId = null;
            resolve(true);
          }
        };

        this._rafId = requestAnimationFrame(tick);
      });
    }
  }

  global.LaneSpinWheel = LaneSpinWheel;
})(window);
