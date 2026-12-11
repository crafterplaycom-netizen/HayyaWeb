
/**
 * Initialize Animated Tab Indicator
 * Creates a sliding underline that matches text width
 */
function initTabAnimation() {
    const tabsWrapper = document.querySelector('.match-tabs');
    if (!tabsWrapper) return;

    // Ensure relative positioning for absolute child
    if (getComputedStyle(tabsWrapper).position === 'static') {
        tabsWrapper.style.position = 'relative';
    }

    // Create indicator if not exists
    let indicator = tabsWrapper.querySelector('.tab-indicator');
    if (!indicator) {
        indicator = document.createElement('div');
        indicator.className = 'tab-indicator';
        tabsWrapper.appendChild(indicator);
    }

    const tabBtns = tabsWrapper.querySelectorAll('.tab-btn');

    // Wrap text in span to measure width accurately
    tabBtns.forEach(btn => {
        // If button has direct text nodes, wrap them
        // Simple check: if innerHTML doesn't start with <span class="tab-text">
        if (!btn.querySelector('.tab-text')) {
            const text = btn.textContent.trim();
            btn.innerHTML = `<span class="tab-text">${text}</span>`;
        }
    });

    function moveIndicator(btn) {
        if (!btn) return;

        const textSpan = btn.querySelector('.tab-text');
        if (!textSpan) return;

        // Calculate geometry
        // We want the indicator to match the text width
        const width = textSpan.offsetWidth;

        // Calculate left position relative to the tabs wrapper
        // btn.offsetLeft is relative to wrapper
        // textSpan.offsetLeft is usually 0 if it's the only child, but let's be safe
        // If button has padding, text centers. 
        // Best approach: (btn.offsetLeft) + (btn.offsetWidth - textSpan.offsetWidth) / 2
        // OR textSpan.getBoundingClientRect().left - tabsWrapper.getBoundingClientRect().left

        const wrapperRect = tabsWrapper.getBoundingClientRect();
        const textRect = textSpan.getBoundingClientRect();

        const relativeLeft = textRect.left - wrapperRect.left + tabsWrapper.scrollLeft;

        indicator.style.width = `${width}px`;
        indicator.style.transform = `translateX(${relativeLeft}px)`;
    }

    // Attach listeners
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            moveIndicator(btn);
        });
    });

    // Handle Resize
    window.addEventListener('resize', () => {
        const activeBtn = tabsWrapper.querySelector('.tab-btn.active');
        if (activeBtn) moveIndicator(activeBtn);
    });

    // Initial position
    // Use setTimeout to ensure layout is settled
    setTimeout(() => {
        const activeBtn = tabsWrapper.querySelector('.tab-btn.active');
        if (activeBtn) moveIndicator(activeBtn);
        // Fade in indicator after positioning to avoid jump
        indicator.style.opacity = '1';
    }, 100);
}

// Initialize on load
document.addEventListener('DOMContentLoaded', initTabAnimation);
