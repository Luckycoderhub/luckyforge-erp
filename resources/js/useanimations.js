import lottie from 'lottie-web/build/player/lottie_light';
import { animationRegistry } from './animations/registry';

const motionMediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
let prefersReducedMotion = motionMediaQuery.matches;

motionMediaQuery.addEventListener?.('change', (e) => {
    prefersReducedMotion = e.matches;
});

const activeInstances = new Map();

/**
 * Recolor stroke/fill paths inside Lottie SVG to follow currentColor
 */
function applyCurrentColor(container) {
    const svg = container.querySelector('svg');
    if (!svg) return;
    svg.style.width = '100%';
    svg.style.height = '100%';
    svg.style.display = 'block';

    const paths = svg.querySelectorAll('path, circle, rect, line, polygon');
    paths.forEach((p) => {
        const stroke = p.getAttribute('stroke');
        if (stroke && stroke !== 'none' && stroke !== 'transparent' && stroke !== '#fff' && stroke !== '#ffffff' && stroke !== 'rgb(255,255,255)') {
            p.style.stroke = 'currentColor';
        }
        const fill = p.getAttribute('fill');
        if (fill && fill !== 'none' && fill !== 'transparent' && fill !== '#fff' && fill !== '#ffffff' && fill !== 'rgb(255,255,255)') {
            p.style.fill = 'currentColor';
        }
    });
}

/**
 * Initialize a single animated icon element
 */
export function initAnimation(el) {
    if (!el || el._useAnimationInstance) return el._useAnimationInstance;

    const iconId = el.getAttribute('data-useanimation');
    if (!iconId) return null;

    const config = animationRegistry[iconId];
    if (!config) {
        console.warn(`[useAnimations] Icon "${iconId}" not found in registry.`);
        return null;
    }

    const interaction = el.getAttribute('data-interaction') || config.interaction || 'hover';
    const isLoop = interaction === 'loop';

    // Ensure stable container dimensions
    const size = el.getAttribute('data-size') || 16;
    el.style.width = el.style.width || `${size}px`;
    el.style.height = el.style.height || `${size}px`;
    el.style.display = el.style.display || 'inline-flex';
    el.style.alignItems = el.style.alignItems || 'center';
    el.style.justifyContent = el.style.justifyContent || 'center';
    el.style.flexShrink = '0';
    el.setAttribute('aria-hidden', 'true');

    // Create Lottie instance
    const anim = lottie.loadAnimation({
        container: el,
        renderer: 'svg',
        loop: isLoop && !prefersReducedMotion,
        autoplay: false,
        animationData: config.data,
    });

    let isToggled = false;
    let isPlaying = false;

    anim.addEventListener('DOMLoaded', () => {
        applyCurrentColor(el);
        if (isLoop) {
            if (!prefersReducedMotion) {
                anim.play();
            } else {
                anim.goToAndStop(0, true);
            }
        } else {
            anim.goToAndStop(0, true);
        }
    });

    anim.addEventListener('complete', () => {
        isPlaying = false;
    });

    // Determine target element for user interactions
    const triggerMode = el.getAttribute('data-trigger');
    let triggerEl = el;
    if (triggerMode === 'parent' || triggerMode === 'button') {
        triggerEl = el.closest('button, a, label, [role="button"]') || el.parentElement || el;
    } else if (triggerMode && triggerMode.startsWith('closest:')) {
        const selector = triggerMode.substring(8);
        triggerEl = el.closest(selector) || el;
    }

    // Attach interaction handlers
    const cleanups = [];

    const addListener = (target, event, handler) => {
        target.addEventListener(event, handler);
        cleanups.push(() => target.removeEventListener(event, handler));
    };

    if (interaction === 'hover') {
        addListener(triggerEl, 'mouseenter', () => {
            if (prefersReducedMotion) return;
            anim.setDirection(1);
            anim.play();
        });
        addListener(triggerEl, 'mouseleave', () => {
            if (prefersReducedMotion) return;
            anim.setDirection(-1);
            anim.play();
        });
    } else if (interaction === 'hover-replay') {
        addListener(triggerEl, 'mouseenter', () => {
            if (prefersReducedMotion) return;
            anim.goToAndPlay(0, true);
        });
    } else if (interaction === 'click-replay') {
        addListener(triggerEl, 'click', () => {
            if (prefersReducedMotion) return;
            anim.goToAndPlay(0, true);
        });
    } else if (interaction === 'click-toggle') {
        const handleToggle = () => {
            isToggled = !isToggled;
            if (prefersReducedMotion) {
                anim.goToAndStop(isToggled ? anim.totalFrames - 1 : 0, true);
            } else {
                anim.setDirection(isToggled ? 1 : -1);
                anim.play();
            }
        };
        addListener(triggerEl, 'click', handleToggle);
    }

    const instance = {
        id: iconId,
        element: el,
        anim,
        play: () => {
            if (prefersReducedMotion) return;
            anim.goToAndPlay(0, true);
        },
        toggle: (state) => {
            isToggled = typeof state === 'boolean' ? state : !isToggled;
            if (prefersReducedMotion) {
                anim.goToAndStop(isToggled ? anim.totalFrames - 1 : 0, true);
            } else {
                anim.setDirection(isToggled ? 1 : -1);
                anim.play();
            }
        },
        stop: () => anim.stop(),
        destroy: () => {
            cleanups.forEach((c) => c());
            anim.destroy();
            el._useAnimationInstance = null;
            activeInstances.delete(el);
        },
    };

    el._useAnimationInstance = instance;
    activeInstances.set(el, instance);

    return instance;
}

/**
 * Scan container and initialize all data-useanimation elements
 */
export function initAllAnimations(root = document) {
    if (!root || !root.querySelectorAll) return;
    const elements = root.querySelectorAll('[data-useanimation]');
    elements.forEach((el) => {
        initAnimation(el);
    });
}

/**
 * Cleanup removed elements to prevent memory leaks
 */
const observer = new MutationObserver((mutations) => {
    for (const mutation of mutations) {
        for (const node of mutation.removedNodes) {
            if (node.nodeType === Node.ELEMENT_NODE) {
                if (node.hasAttribute?.('data-useanimation')) {
                    node._useAnimationInstance?.destroy();
                }
                const nested = node.querySelectorAll?.('[data-useanimation]');
                nested?.forEach((el) => el._useAnimationInstance?.destroy());
            }
        }
    }
});

if (typeof document !== 'undefined') {
    observer.observe(document.documentElement || document.body, {
        childList: true,
        subtree: true,
    });
}

// Global API
if (typeof window !== 'undefined') {
    window.useAnimations = {
        init: initAnimation,
        initAll: initAllAnimations,
        registry: animationRegistry,
        get: (el) => (typeof el === 'string' ? document.querySelector(`[data-useanimation="${el}"]`)?._useAnimationInstance : el?._useAnimationInstance),
        toggle: (el) => window.useAnimations.get(el)?.toggle(),
        play: (el) => window.useAnimations.get(el)?.play(),
    };
}
