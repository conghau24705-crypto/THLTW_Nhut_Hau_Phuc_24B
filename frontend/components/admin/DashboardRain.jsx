"use client";

import { useEffect, useRef } from "react";

const maxDrift = 72;
const offscreenMargin = 96;

function makeDrop(width, height) {
  return {
    x: Math.random() * (width + offscreenMargin * 2) - offscreenMargin,
    y: Math.random() * (height + offscreenMargin * 2) - offscreenMargin,
    depth: 0.35 + Math.random() * 0.65,
  };
}

export default function DashboardRain({ enabled }) {
  const canvas = useRef(null);

  useEffect(() => {
    if (!enabled) return;
    const layer = canvas.current;
    const context = layer?.getContext("2d");
    if (!context) return;

    const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
    let drops = [];
    let width = 0;
    let height = 0;
    let frame = 0;
    let lastFrame = 0;
    let lastMove = 0;
    let pointer;
    let driftX = 0;
    let driftY = 0;
    let targetX = 0;
    let targetY = 0;

    function resize() {
      const bounds = layer.getBoundingClientRect();
      width = bounds.width;
      height = bounds.height;
      const density = Math.min(window.devicePixelRatio || 1, 1.5);
      layer.width = Math.round(width * density);
      layer.height = Math.round(height * density);
      context.setTransform(density, 0, 0, density, 0, 0);
      const count = Math.min(160, Math.round(width * height / 7200));
      drops = Array.from({ length: count }, () => makeDrop(width, height));
    }

    function clearPointer() {
      pointer = undefined;
      targetX = 0;
      targetY = 0;
    }

    function steer(event) {
      if (event.pointerType !== "mouse" || !frame) return;
      if (pointer) {
        const dx = event.clientX - pointer.x;
        const dy = event.clientY - pointer.y;
        const distance = Math.hypot(dx, dy);
        const scale = distance ? Math.min(3, maxDrift / distance) : 0;
        targetX = dx * scale;
        targetY = dy * scale;
        lastMove = performance.now();
      }
      pointer = { x: event.clientX, y: event.clientY };
    }

    function draw(time) {
      const seconds = lastFrame ? Math.min((time - lastFrame) / 1000, 0.035) : 0;
      lastFrame = time;
      if (time - lastMove > 110) {
        targetX = 0;
        targetY = 0;
      }
      const ease = 1 - Math.exp(-seconds * 10);
      driftX += (targetX - driftX) * ease;
      driftY += (targetY - driftY) * ease;

      context.clearRect(0, 0, width, height);
      context.strokeStyle = "#d5e7f7";
      for (const drop of drops) {
        const depth = drop.depth;
        drop.y += seconds * (145 + 260 * depth);
        if (drop.y > height + offscreenMargin) {
          drop.y = -offscreenMargin;
          drop.x = makeDrop(width, height).x;
        }
        const x = drop.x + driftX * depth;
        const y = drop.y + driftY * depth;
        context.globalAlpha = 0.055 + depth * 0.14;
        context.lineWidth = 0.55 + depth * 0.45;
        context.beginPath();
        context.moveTo(x, y);
        context.lineTo(x + (3 - driftX * 0.12) * depth, y - (12 + depth * 15));
        context.stroke();
      }
      frame = requestAnimationFrame(draw);
    }

    function syncAnimation() {
      cancelAnimationFrame(frame);
      frame = 0;
      lastFrame = 0;
      clearPointer();
      driftX = 0;
      driftY = 0;
      context.clearRect(0, 0, width, height);
      if (!motion.matches && !document.hidden) frame = requestAnimationFrame(draw);
    }

    resize();
    syncAnimation();
    window.addEventListener("resize", resize);
    window.addEventListener("pointermove", steer, { passive: true });
    document.documentElement.addEventListener("pointerleave", clearPointer);
    document.addEventListener("visibilitychange", syncAnimation);
    motion.addEventListener("change", syncAnimation);
    return () => {
      cancelAnimationFrame(frame);
      window.removeEventListener("resize", resize);
      window.removeEventListener("pointermove", steer);
      document.documentElement.removeEventListener("pointerleave", clearPointer);
      document.removeEventListener("visibilitychange", syncAnimation);
      motion.removeEventListener("change", syncAnimation);
    };
  }, [enabled]);

  return enabled ? <canvas className="dashboard-rain" ref={canvas} aria-hidden="true" /> : null;
}
