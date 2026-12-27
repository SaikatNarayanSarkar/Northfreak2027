<canvas id="seasonal-snowfall" aria-hidden="true"></canvas>
<div class="festive-decor" aria-hidden="true">
  <div class="festive-lights">
    <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
    <span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span>
  </div>
  <div class="festive-scene">
    <span class="festive-snowman">⛄</span>
    <span class="festive-tree">🎄</span>
    <span class="festive-ornament ornament-one"></span>
    <span class="festive-ornament ornament-two"></span>
    <span class="festive-ornament ornament-three"></span>
    <span class="festive-gift gift-one">🎁</span>
    <span class="festive-gift gift-two">🎁</span>
  </div>
</div>
<style>
  #seasonal-snowfall {
    position: fixed;
    inset: 0;
    z-index: 49;
    width: 100%;
    height: 100%;
    pointer-events: none;
  }

  .festive-decor {
    position: fixed;
    inset: 0;
    z-index: 48;
    overflow: hidden;
    pointer-events: none;
  }

  .festive-lights {
    position: absolute;
    top: -1px;
    left: -2%;
    display: flex;
    width: 104%;
    height: 44px;
    justify-content: space-around;
    border-top: 2px solid rgba(30, 42, 34, 0.55);
    border-radius: 0 0 50% 50%;
  }

  .festive-lights span {
    width: 11px;
    height: 16px;
    margin-top: 2px;
    border-radius: 50% 50% 45% 45%;
    background: #e83c42;
    box-shadow: 0 0 12px 3px rgba(232, 60, 66, 0.65);
    animation: festive-light-glow 2.4s ease-in-out infinite alternate;
  }

  .festive-lights span:nth-child(4n + 2) {
    background: #ffd45e;
    box-shadow: 0 0 12px 3px rgba(255, 212, 94, 0.7);
    animation-delay: -0.7s;
  }

  .festive-lights span:nth-child(4n + 3) {
    background: #55d68b;
    box-shadow: 0 0 12px 3px rgba(85, 214, 139, 0.65);
    animation-delay: -1.2s;
  }

  .festive-lights span:nth-child(4n) {
    background: #74c9ff;
    box-shadow: 0 0 12px 3px rgba(116, 201, 255, 0.65);
    animation-delay: -1.8s;
  }

  .festive-scene {
    position: absolute;
    right: clamp(12px, 4vw, 56px);
    bottom: 8px;
    width: 205px;
    height: 138px;
    transform: scale(0.62);
    transform-origin: bottom right;
    filter: drop-shadow(0 3px 4px rgba(0, 0, 0, 0.22));
  }

  .festive-snowman,
  .festive-tree,
  .festive-gift {
    position: absolute;
    line-height: 1;
    user-select: none;
  }

  .festive-snowman {
    bottom: 1px;
    left: 0;
    font-size: 76px;
  }

  .festive-tree {
    right: 3px;
    bottom: 0;
    font-size: 110px;
  }

  .festive-ornament {
    position: absolute;
    z-index: 1;
    width: 13px;
    height: 13px;
    border: 1px solid rgba(255, 255, 255, 0.75);
    border-radius: 50%;
    background: #d82936;
    box-shadow: 0 0 9px rgba(255, 67, 66, 0.8);
  }

  .ornament-one {
    top: 52px;
    right: 48px;
  }

  .ornament-two {
    top: 81px;
    right: 22px;
    width: 11px;
    height: 11px;
  }

  .ornament-three {
    top: 91px;
    right: 61px;
    width: 10px;
    height: 10px;
  }

  .festive-gift {
    bottom: 0;
    font-size: 34px;
  }

  .gift-one {
    right: 99px;
  }

  .gift-two {
    right: 78px;
    bottom: -3px;
    font-size: 29px;
  }

  @keyframes festive-light-glow {
    from { opacity: 0.65; }
    to { opacity: 1; }
  }

  @media (max-width: 640px) {
    .festive-lights {
      height: 34px;
    }

    .festive-lights span {
      width: 8px;
      height: 12px;
    }

    .festive-scene {
      right: 4px;
      bottom: 2px;
      transform: scale(0.55);
    }
  }

  @media (max-height: 480px) {
    .festive-scene {
      display: none;
    }
  }

  @media (prefers-reduced-motion: reduce) {
    .festive-lights span {
      animation: none;
    }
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
