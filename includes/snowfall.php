<canvas id="seasonal-snowfall" aria-hidden="true"></canvas>
<style>
  #seasonal-snowfall {
    position: fixed;
    inset: 0;
    z-index: 49;
    width: 100%;
    height: 100%;
    pointer-events: none;
  }
</style>
<script>
  (() => {
    if (!window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const canvas = document.getElementById('seasonal-snowfall');
    const context = canvas && canvas.getContext('2d');
    if (!context) return;

    const flakes = [];
    let width = 0;
    let height = 0;
    let animationFrame = 0;
    let previousTime = 0;

    const createFlake = (startAtRandomHeight) => {
      const isLarge = Math.random() < 0.2;
      return {
        x: Math.random() * width,
        y: startAtRandomHeight ? Math.random() * height : -8,
        radius: isLarge ? 8 + Math.random() * 8 : 1 + Math.random() * 2,
        speed: isLarge ? 7 + Math.random() * 12 : 12 + Math.random() * 24,
        drift: -5 + Math.random() * 10,
        sway: 3 + Math.random() * 7,
        phase: Math.random() * Math.PI * 2,
        phaseSpeed: 0.5 + Math.random() * 1.1,
        rotation: Math.random() * Math.PI * 2,
        rotationSpeed: -0.35 + Math.random() * 0.7,
        glyph: Math.random() < 0.5 ? '❅' : '❆',
        isLarge,
        opacity: 0.3 + Math.random() * 0.55
      };
    };

    const resize = () => {
      const pixelRatio = Math.min(window.devicePixelRatio || 1, 1.5);
      width = window.innerWidth;
      height = window.innerHeight;
      canvas.width = Math.round(width * pixelRatio);
      canvas.height = Math.round(height * pixelRatio);
      context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);

      const flakeCount = Math.min(100, Math.max(32, Math.round(width * height / 18000)));
      flakes.length = 0;
      for (let i = 0; i < flakeCount; i += 1) {
        flakes.push(createFlake(true));
      }
    };

    const draw = (time) => {
      if (!previousTime) previousTime = time;
      const delta = Math.min((time - previousTime) / 1000, 0.04);
      previousTime = time;
      context.clearRect(0, 0, width, height);

      flakes.forEach((flake) => {
        flake.y += flake.speed * delta;
        flake.x += (flake.drift + Math.sin(flake.phase) * flake.sway) * delta;
        flake.phase += flake.phaseSpeed * delta;
        flake.rotation += flake.rotationSpeed * delta;

        if (flake.y > height + 8) {
          Object.assign(flake, createFlake(false));
        } else if (flake.x < -8) {
          flake.x = width + 8;
        } else if (flake.x > width + 8) {
          flake.x = -8;
        }

        context.globalAlpha = flake.opacity;
        context.fillStyle = '#fff';
        if (flake.isLarge) {
          context.save();
          context.translate(flake.x, flake.y);
          context.rotate(flake.rotation);
          context.font = `${flake.radius * 2}px serif`;
          context.textAlign = 'center';
          context.textBaseline = 'middle';
          context.fillText(flake.glyph, 0, 0);
          context.restore();
        } else {
          context.beginPath();
          context.arc(flake.x, flake.y, flake.radius, 0, Math.PI * 2);
          context.fill();
        }
      });

      context.globalAlpha = 1;
      animationFrame = window.requestAnimationFrame(draw);
    };

    const pause = () => {
      window.cancelAnimationFrame(animationFrame);
      animationFrame = 0;
      previousTime = 0;
    };

    const resume = () => {
      if (!document.hidden && !animationFrame) {
        animationFrame = window.requestAnimationFrame(draw);
      }
    };

    resize();
    window.addEventListener('resize', resize, { passive: true });
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        pause();
      } else {
        resume();
      }
    });
    resume();
  })();
</script>
