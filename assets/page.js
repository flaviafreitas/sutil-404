(() => {
  const page = document.querySelector('main.s404-page');
  const footer = page?.nextElementSibling;
  if (!footer?.matches('footer, [role="contentinfo"]')) {
    return;
  }

  function updateFooterOverlap() {
    const style = getComputedStyle(footer);
    const overlap = Math.max(
      Number.parseFloat(style.borderTopLeftRadius) || 0,
      Number.parseFloat(style.borderTopRightRadius) || 0
    );

    // Extend the background beneath rounded corners while keeping the card clear.
    page.style.setProperty('--s404-footer-overlap', overlap + 'px');
    footer.style.setProperty('--s404-footer-overlap', overlap + 'px');
    footer.classList.toggle('s404-overlapping-footer', overlap > 0);
  }

  window.addEventListener('resize', updateFooterOverlap);
  updateFooterOverlap();
})();
