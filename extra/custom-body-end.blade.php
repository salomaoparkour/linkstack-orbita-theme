{{--

|--------------------------------------------------------------------------
| Custom body end — orbita 1.0 "Living mesh + shockwave"
|--------------------------------------------------------------------------

Draws the living constellation behind the page:

  · a quiet layer of static stars
  · nodes drifting along a large flow field
  · the whole constellation rotating slowly around the centre
  · tap or click: a shockwave expands from the pointer, displaces nearby
    mesh nodes, and briefly brightens the stars and links along its crest

No motion sensors are used, so no permission prompt appears on iOS.

The background controls are read from CSS when the page loads. The five
shockwave controls are read whenever a new wave starts, so changes made in
the browser inspector apply to the next tap without a reload.

--}}

<canvas id="ls-mesh" aria-hidden="true"></canvas>
<div id="ls-glow" aria-hidden="true"></div>

<script>
(function () {
  'use strict';
  try {
    var canvas = document.getElementById('ls-mesh');
    if (!canvas || !canvas.getContext) return;
    var ctx = canvas.getContext('2d');
    var panel = document.querySelector('.container');
    var motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    var reduced = !!(motionQuery && motionQuery.matches);

    /* ---- read the tuning knobs from CSS custom properties ---- */
    function cssNum(name, fallback) {
      var raw = getComputedStyle(document.documentElement).getPropertyValue(name);
      var value = parseFloat(raw);
      return isNaN(value) ? fallback : value;
    }

    function clamp(value, minimum, maximum) {
      return Math.min(maximum, Math.max(minimum, value));
    }

    var CFG = {
      stars:      cssNum('--orbita-background-star-count', 420),
      nodes:      cssNum('--orbita-background-node-count', 105),
      linkDist:   cssNum('--orbita-background-link-distance', 124),
      speed:      cssNum('--orbita-background-speed', 0.5),
      driftSpeed: cssNum('--orbita-background-drift-speed', 1),
      spinSpeed:  cssNum('--orbita-background-rotation-speed', 1),
      twinkle:    cssNum('--orbita-background-twinkle-speed', 1),
      sheenSpeed: cssNum('--orbita-card-sheen-speed', 1),
      sheen:      cssNum('--orbita-card-sheen-travel', 34)
    };

    /* The master speed multiplies node drift and constellation rotation. */
    CFG.driftSpeed *= CFG.speed;
    CFG.spinSpeed *= CFG.speed;

    /*
     * Shockwave values are intentionally read for every new wave. Each wave
     * keeps its own settings for its full lifetime, while the next tap picks
     * up any CSS changes made in Advanced Config or the browser inspector.
     */
    function readWaveConfig() {
      return {
        speed: clamp(cssNum('--orbita-tap-wave-speed', 0.5), 0.01, 3),
        glow:  clamp(cssNum('--orbita-tap-wave-glow', 0.10), 0, 1),
        push:  clamp(cssNum('--orbita-tap-wave-push', 30), 0, 60),
        width: clamp(cssNum('--orbita-tap-wave-width', 50), 1, 200),
        life:  clamp(cssNum('--orbita-tap-wave-duration', 2600), 100, 10000)
      };
    }

    function updateWaveExit(wave) {
      var farthestX = Math.max(wave.x, w - wave.x);
      var farthestY = Math.max(wave.y, h - wave.y);
      var exitRadius = Math.sqrt(
        farthestX * farthestX + farthestY * farthestY
      ) + wave.width * 3;
      wave.exitAt = exitRadius / wave.speed;
    }

    var w = 0, h = 0, fieldW = 0, fieldH = 0;
    var dpr = 1, rot = 0, last = 0;
    var stars = [], nodes = [], waves = [];
    var seeded = false;
    var running = false;

    function rand(a, b) {
      return a + Math.random() * (b - a);
    }

    function seed() {
      stars = [];
      for (var i = 0; i < CFG.stars; i++) {
        stars.push({
          x: rand(0, w),
          y: rand(0, h),
          d: Math.random(),
          tw: rand(0, 6.2832)
        });
      }

      nodes = [];
      for (var j = 0; j < CFG.nodes; j++) {
        nodes.push({
          x: rand(-80, w + 80),
          y: rand(-80, h + 80),
          d: rand(0.35, 1),
          ph: rand(0, 6.2832)
        });
      }
      seeded = true;
    }

    function resize(force) {
      var canvasRect = canvas.getBoundingClientRect();
      var nw = canvasRect.width || window.innerWidth;
      var nh = canvasRect.height || window.innerHeight;

      /*
       * Mobile browsers change the viewport height while scrolling. Avoid
       * reseeding for that small change so the sky does not jump.
       */
      if (!force && w && Math.abs(nw - w) < 2 && Math.abs(nh - h) < 160) {
        if (Math.abs(nh - h) < 2) return;

        /*
         * Keep the existing star and node positions, but resize the canvas
         * bitmap so pointer coordinates remain aligned with the visible sky.
         */
        h = nh;
        dpr = Math.min(2, window.devicePixelRatio || 1);
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        for (var activeWave = 0; activeWave < waves.length; activeWave++) {
          updateWaveExit(waves[activeWave]);
        }
        if (reduced) draw(0, 16);
        return;
      }

      var sx = fieldW ? nw / fieldW : 1;
      var sy = fieldH ? nh / fieldH : 1;
      w = nw;
      h = nh;
      fieldW = nw;
      fieldH = nh;
      dpr = Math.min(2, window.devicePixelRatio || 1);
      canvas.width = Math.round(w * dpr);
      canvas.height = Math.round(h * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      if (!seeded) {
        seed();
      } else {
        for (var i = 0; i < nodes.length; i++) {
          nodes[i].x *= sx;
          nodes[i].y *= sy;
        }
        for (var j = 0; j < stars.length; j++) {
          stars[j].x *= sx;
          stars[j].y *= sy;
        }
        waves = [];
      }

      if (reduced) draw(0, 16);
    }

    function draw(now, dt) {
      var i, j, k;
      ctx.clearRect(0, 0, w, h);
      rot += dt * 0.000021 * CFG.spinSpeed;

      /* Age active waves. Their configured duration is their maximum lifetime. */
      for (i = waves.length - 1; i >= 0; i--) {
        waves[i].t += dt;
        if (waves[i].t > waves[i].life || waves[i].t > waves[i].exitAt) {
          waves.splice(i, 1);
        }
      }

      /* Static sky. Stars flare where a visible wave crest passes. */
      for (i = 0; i < stars.length; i++) {
        var s = stars[i];
        var starLight = 0;

        for (k = 0; k < waves.length; k++) {
          var starWave = waves[k];
          var starRadius = starWave.t * starWave.speed;
          var starDx = s.x - starWave.x;
          var starDy = s.y - starWave.y;
          var starDistance = Math.sqrt(starDx * starDx + starDy * starDy);
          var starFade = 1 - starWave.t / starWave.life;
          var starCrest = Math.exp(
            -Math.pow((starDistance - starRadius) / (starWave.width * 0.78), 2)
          ) * starFade;
          var starWaveLight = starCrest * starWave.glow;
          if (starWaveLight > starLight) starLight = starWaveLight;
        }

        var twinkle = 0.8 + 0.2 * Math.sin(now / 1100 * CFG.twinkle + s.tw);
        var starAlpha = Math.min(1, (0.10 + 0.34 * s.d) * twinkle + starLight * 0.9);
        var starSize = (0.5 + s.d * 0.8) * (1 + starLight * 1.8);

        if (starLight > 0.02) {
          var starGradient = ctx.createRadialGradient(
            s.x, s.y, 0, s.x, s.y, starSize * 5
          );
          starGradient.addColorStop(
            0,
            'rgba(216,224,255,' + Math.min(1, starAlpha * 0.6).toFixed(3) + ')'
          );
          starGradient.addColorStop(1, 'rgba(216,224,255,0)');
          ctx.fillStyle = starGradient;
          ctx.beginPath();
          ctx.arc(s.x, s.y, starSize * 5, 0, 6.2832);
          ctx.fill();
        }

        ctx.fillStyle = 'rgba(228,232,255,' + starAlpha.toFixed(3) + ')';
        ctx.beginPath();
        ctx.arc(s.x, s.y, starSize, 0, 6.2832);
        ctx.fill();
      }

      /*
       * Move nodes through the flow field, rotate them, and apply temporary
       * wave displacement only to their drawn position. Their real position
       * is never changed by a wave, so the mesh returns on its own.
       */
      var cx = w / 2;
      var cy = h / 2;
      var co = Math.cos(rot);
      var si = Math.sin(rot);

      for (i = 0; i < nodes.length; i++) {
        var p = nodes[i];
        var fx = Math.sin(p.y * 0.0045 + now * 0.00012 + p.ph) * 0.05;
        var fy = Math.cos(p.x * 0.0045 - now * 0.0001 + p.ph) * 0.05;
        p.x += (fx + 0.012) * dt * CFG.driftSpeed;
        p.y += (fy - 0.008) * dt * CFG.driftSpeed;

        if (p.x < -90) p.x = fieldW + 90;
        if (p.x > fieldW + 90) p.x = -90;
        if (p.y < -90) p.y = fieldH + 90;
        if (p.y > fieldH + 90) p.y = -90;

        var ox = p.x - cx;
        var oy = p.y - cy;
        p.sx = cx + ox * co - oy * si;
        p.sy = cy + ox * si + oy * co;
        p.waveLight = 0;

        var displacementX = 0;
        var displacementY = 0;
        var displacementLimit = 0;

        for (k = 0; k < waves.length; k++) {
          var nodeWave = waves[k];
          var nodeRadius = nodeWave.t * nodeWave.speed;
          var vx = p.sx - nodeWave.x;
          var vy = p.sy - nodeWave.y;
          var nodeDistance = Math.sqrt(vx * vx + vy * vy) || 1;
          var nodeFade = 1 - nodeWave.t / nodeWave.life;
          var nodeCrest = Math.exp(
            -Math.pow((nodeDistance - nodeRadius) / nodeWave.width, 2)
          ) * nodeFade;

          if (nodeCrest < 0.005) continue;

          var push = nodeCrest * nodeWave.push;
          displacementX += vx / nodeDistance * push;
          displacementY += vy / nodeDistance * push;
          displacementLimit = Math.max(displacementLimit, nodeWave.push);
          p.waveLight = Math.max(p.waveLight, nodeCrest * nodeWave.glow);
        }

        /*
         * Repeated taps may overlap, but their pushes never add up beyond
         * the strongest active wave's configured displacement.
         */
        var displacement = Math.sqrt(
          displacementX * displacementX + displacementY * displacementY
        );
        if (displacementLimit && displacement > displacementLimit) {
          var displacementScale = displacementLimit / displacement;
          displacementX *= displacementScale;
          displacementY *= displacementScale;
        }

        p.ax = p.sx + displacementX;
        p.ay = p.sy + displacementY;
      }

      /* Links become brighter and thicker only when wave glow is above zero. */
      var maxDistance = CFG.linkDist;
      for (i = 0; i < nodes.length; i++) {
        for (j = i + 1; j < nodes.length; j++) {
          var firstNode = nodes[i];
          var secondNode = nodes[j];
          var linkX = firstNode.ax - secondNode.ax;
          var linkY = firstNode.ay - secondNode.ay;
          var linkDistanceSquared = linkX * linkX + linkY * linkY;
          if (linkDistanceSquared > maxDistance * maxDistance) continue;

          var linkLight = Math.max(firstNode.waveLight, secondNode.waveLight);
          var linkOpacity = (1 - Math.sqrt(linkDistanceSquared) / maxDistance) *
            (0.28 + linkLight * 0.85);
          ctx.strokeStyle = 'rgba(196,206,255,' +
            Math.min(0.95, linkOpacity).toFixed(3) + ')';
          ctx.lineWidth = 0.7 + linkLight * 0.9;
          ctx.beginPath();
          ctx.moveTo(firstNode.ax, firstNode.ay);
          ctx.lineTo(secondNode.ax, secondNode.ay);
          ctx.stroke();
        }
      }

      for (i = 0; i < nodes.length; i++) {
        var n = nodes[i];
        var nodeAlpha = Math.min(1, 0.2 + 0.45 * n.d + n.waveLight * 0.7);
        var nodeSize = (0.9 + n.d * 0.85) * (1 + n.waveLight * 1.5);

        if (n.waveLight > 0.02) {
          var nodeGradient = ctx.createRadialGradient(
            n.ax, n.ay, 0, n.ax, n.ay, nodeSize * 6
          );
          nodeGradient.addColorStop(
            0,
            'rgba(206,216,255,' + Math.min(1, n.waveLight * 0.45).toFixed(3) + ')'
          );
          nodeGradient.addColorStop(1, 'rgba(206,216,255,0)');
          ctx.fillStyle = nodeGradient;
          ctx.beginPath();
          ctx.arc(n.ax, n.ay, nodeSize * 6, 0, 6.2832);
          ctx.fill();
        }

        ctx.fillStyle = 'rgba(226,230,255,' + nodeAlpha.toFixed(3) + ')';
        ctx.beginPath();
        ctx.arc(n.ax, n.ay, nodeSize, 0, 6.2832);
        ctx.fill();
      }

      /* Draw light rings after the mesh so they remain visible but subtle. */
      ctx.globalCompositeOperation = 'lighter';
      for (k = 0; k < waves.length; k++) {
        var ringWave = waves[k];
        if (ringWave.glow <= 0) continue;

        var ringRadius = ringWave.t * ringWave.speed;
        var ringFade = Math.pow(
          Math.max(0, 1 - ringWave.t / ringWave.life),
          1.7
        );
        var ringInner = Math.max(0.1, ringRadius - ringWave.width * 1.06);
        var ringOuter = ringRadius + ringWave.width * 0.6;
        var ringGradient = ctx.createRadialGradient(
          ringWave.x,
          ringWave.y,
          ringInner,
          ringWave.x,
          ringWave.y,
          ringOuter
        );
        ringGradient.addColorStop(0, 'rgba(110,132,255,0)');
        ringGradient.addColorStop(
          0.68,
          'rgba(140,162,255,' +
            Math.min(1, 0.075 * ringFade * ringWave.glow).toFixed(3) + ')'
        );
        ringGradient.addColorStop(
          0.93,
          'rgba(226,234,255,' +
            Math.min(1, 0.17 * ringFade * ringWave.glow).toFixed(3) + ')'
        );
        ringGradient.addColorStop(1, 'rgba(226,234,255,0)');
        ctx.fillStyle = ringGradient;
        ctx.beginPath();
        ctx.arc(ringWave.x, ringWave.y, ringOuter, 0, 6.2832);
        ctx.fill();

        var flashLife = Math.min(500, ringWave.life);
        if (ringWave.t < flashLife) {
          var flashFade = 1 - ringWave.t / flashLife;
          var flashRadius = clamp(ringWave.width * 0.68, 18, 48);
          var flashGradient = ctx.createRadialGradient(
            ringWave.x,
            ringWave.y,
            0,
            ringWave.x,
            ringWave.y,
            flashRadius
          );
          flashGradient.addColorStop(
            0,
            'rgba(255,255,255,' +
              Math.min(1, 0.5 * flashFade * ringWave.glow).toFixed(3) + ')'
          );
          flashGradient.addColorStop(1, 'rgba(210,220,255,0)');
          ctx.fillStyle = flashGradient;
          ctx.beginPath();
          ctx.arc(ringWave.x, ringWave.y, flashRadius, 0, 6.2832);
          ctx.fill();
        }
      }
      ctx.globalCompositeOperation = 'source-over';
    }

    /* Slow highlight sweep across the glass. No sensors are involved. */
    function sheen(now) {
      if (!panel) return;
      panel.style.setProperty(
        '--mx',
        (50 + Math.sin(now / 7000 * CFG.sheenSpeed) * CFG.sheen).toFixed(1) + '%'
      );
      panel.style.setProperty(
        '--my',
        (10 + Math.cos(now / 9000 * CFG.sheenSpeed) * 12).toFixed(1) + '%'
      );
    }

    function frame(now) {
      if (reduced) {
        running = false;
        return;
      }

      var dt = Math.min(48, now - (last || now - 16));
      last = now;
      sheen(now);
      draw(now, dt);
      window.requestAnimationFrame(frame);
    }

    function startAnimation() {
      if (reduced || running) return;
      running = true;
      last = 0;
      window.requestAnimationFrame(frame);
    }

    window.addEventListener('resize', function () {
      resize(false);
    });

    window.addEventListener('orientationchange', function () {
      window.setTimeout(function () {
        resize(true);
      }, 300);
    });

    function waveAt(x, y) {
      if (reduced) return;
      var waveSettings = readWaveConfig();
      if (waves.length >= 5) waves.shift();
      var wave = {
        x: x,
        y: y,
        t: 0,
        speed: waveSettings.speed,
        glow: waveSettings.glow,
        push: waveSettings.push,
        width: waveSettings.width,
        life: waveSettings.life
      };
      updateWaveExit(wave);
      waves.push(wave);
    }

    /*
     * Start the wave as soon as the pointer touches the screen. The passive
     * listener never blocks scrolling, dragging, or normal link behaviour.
     */
    window.addEventListener('pointerdown', function (event) {
      if (reduced || event.isPrimary === false || event.button !== 0) return;
      waveAt(event.clientX, event.clientY);
    }, { passive: true });

    function motionPreferenceChanged(event) {
      reduced = event.matches;
      waves = [];

      if (reduced) {
        draw(0, 16);
      } else {
        startAnimation();
      }
    }

    if (motionQuery) {
      if (motionQuery.addEventListener) {
        motionQuery.addEventListener('change', motionPreferenceChanged);
      } else if (motionQuery.addListener) {
        motionQuery.addListener(motionPreferenceChanged);
      }
    }

    resize(true);
    if (reduced) {
      draw(0, 16);
    } else {
      startAnimation();
    }
  } catch (err) {
    /* Never let the decorative background break the page. */
    if (window.console) console.warn('orbita theme:', err);
  }
})();
</script>
