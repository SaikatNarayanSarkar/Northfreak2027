<div class="valentines-overlay" aria-hidden="true">
  <div class="valentines-hearts">
    <span>♥</span><span>♥</span><span>♥</span><span>♥</span><span>♥</span>
    <span>♥</span><span>♥</span><span>♥</span><span>♥</span><span>♥</span>
  </div>
  <div class="valentines-roses">
    <span class="rose rose-back-left">🌹</span>
    <span class="rose rose-back-right">🌹</span>
    <span class="rose rose-center">🌹</span>
    <span class="rose rose-front-left">🌹</span>
    <span class="rose rose-front-right">🌹</span>
  </div>
</div>
<style>
  .valentines-overlay {
    position: fixed;
    inset: 0;
    z-index: 49;
    overflow: hidden;
    pointer-events: none;
  }

  .valentines-hearts {
    position: absolute;
    inset: 0;
  }

  .valentines-hearts span {
    position: absolute;
    bottom: -3rem;
    color: #ff6f91;
    font-size: clamp(14px, 2vw, 26px);
    opacity: 0;
    text-shadow: 0 2px 8px rgba(173, 25, 65, 0.3);
    animation: valentines-float 18s linear infinite;
  }

  .valentines-hearts span:nth-child(1) { left: 5%; animation-delay: 0s; }
  .valentines-hearts span:nth-child(2) { left: 14%; animation-delay: -1.8s; }
  .valentines-hearts span:nth-child(3) { left: 23%; animation-delay: -3.6s; }
  .valentines-hearts span:nth-child(4) { left: 32%; animation-delay: -5.4s; }
  .valentines-hearts span:nth-child(5) { left: 41%; animation-delay: -7.2s; }
  .valentines-hearts span:nth-child(6) { left: 50%; animation-delay: -9s; }
  .valentines-hearts span:nth-child(7) { left: 59%; animation-delay: -10.8s; }
  .valentines-hearts span:nth-child(8) { left: 68%; animation-delay: -12.6s; }
  .valentines-hearts span:nth-child(9) { left: 77%; animation-delay: -14.4s; }
  .valentines-hearts span:nth-child(10) { left: 86%; animation-delay: -16.2s; }

  .valentines-hearts span:nth-child(3n) {
    color: #e83c62;
    font-size: clamp(18px, 2.4vw, 32px);
  }

  .valentines-hearts span:nth-child(4n) {
    color: #ffb4c7;
  }

  .valentines-roses {
    position: absolute;
    right: clamp(12px, 3vw, 38px);
    top: 10rem;
    width: 100px;
    height: 94px;
    filter: drop-shadow(0 3px 5px rgba(0, 0, 0, 0.25));
  }

  .valentines-roses .rose {
    position: absolute;
    display: block;
    font-size: 39px;
    line-height: 1;
    transform-origin: bottom center;
  }

  .rose-back-left {
    top: 0;
    left: 11px;
    transform: rotate(-18deg);
  }

  .rose-back-right {
    top: 0;
    right: 9px;
    transform: rotate(17deg);
  }

  .rose-center {
    top: -9px;
    left: 31px;
  }

  .rose-front-left {
    top: 23px;
    left: 0;
    transform: rotate(-27deg);
  }

  .rose-front-right {
    top: 23px;
    right: 0;
    transform: rotate(25deg);
  }

  @keyframes valentines-float {
    0% {
      opacity: 0;
      transform: translate3d(0, 0, 0) rotate(-12deg) scale(0.75);
    }
    12% {
      opacity: 0.7;
    }
    50% {
      transform: translate3d(22px, -55vh, 0) rotate(12deg) scale(1);
    }
    88% {
      opacity: 0.55;
    }
    100% {
      opacity: 0;
      transform: translate3d(-12px, -110vh, 0) rotate(-8deg) scale(0.8);
    }
  }

  @media (max-width: 640px) {
    .valentines-roses {
      right: 8px;
      top: 9rem;
      transform: scale(0.75);
      transform-origin: bottom right;
    }
  }

  @media (max-height: 480px) {
    .valentines-roses {
      display: none;
    }
  }

  @media (prefers-reduced-motion: reduce) {
    .valentines-hearts {
      display: none;
    }
  }
</style>
