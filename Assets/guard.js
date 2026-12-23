(() => {
  const watched = new WeakSet();
  const stop = event => event.stopPropagation();
  function bind(root) {
    if (!(root instanceof Element) || watched.has(root)) return;
    watched.add(root);
    root.style.overscrollBehavior = "contain";
    for (const type of ["keydown","keyup","keypress","wheel","touchstart","touchmove","touchend","pointerdown","pointermove","pointerup","scroll"]) {
      root.addEventListener(type, stop, { passive: true });
    }
  }
  const selector = ".plandalf-frame-host,[data-plandalf-mount]";
  function scan(node) {
    if (!(node instanceof Element)) return;
    if (node.matches(selector)) bind(node);
    node.querySelectorAll(selector).forEach(bind);
  }
  new MutationObserver(records => {
    for (const record of records) record.addedNodes.forEach(scan);
  }).observe(document.documentElement, { childList: true, subtree: true });
  scan(document.documentElement);
})();
