/* 邦.藩 static export — vanilla interactivity */
(function () {
  "use strict";
  var root = document.documentElement;

  /* ---- Theme toggle ---- */
  function setTheme(t) {
    if (t === "dark") { root.classList.add("dark"); root.style.colorScheme = "dark"; }
    else { root.classList.remove("dark"); root.style.colorScheme = "light"; }
  }
  try {
    var saved = localStorage.getItem("theme");
    if (!saved) saved = "dark";
    setTheme(saved);
  } catch (e) { setTheme("dark"); }

  var SUN = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-[1.05rem]"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path></svg>';
  var MOON = '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-[1.05rem]"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path></svg>';
  var themeBtn = document.querySelector('button[aria-label="切换主题"]');
  if (themeBtn) {
    function syncIcon(){ themeBtn.innerHTML = root.classList.contains("dark") ? SUN : MOON; }
    syncIcon();
    themeBtn.addEventListener("click", function () {
      var next = root.classList.contains("dark") ? "light" : "dark";
      setTheme(next);
      try { localStorage.setItem("theme", next); } catch (e) {}
      syncIcon();
    });
  }

  /* ---- 访问 hover dropdown ---- */
  var visitBtn = Array.prototype.find.call(document.querySelectorAll("button"), function (b) {
    return b.textContent.trim().indexOf("访问") === 0;
  });
  var wrap = visitBtn ? visitBtn.parentElement : null;
  var menu = wrap ? wrap.querySelector('[role="menu"]') : null;
  var chevron = visitBtn ? visitBtn.querySelector("svg") : null;
  var closeTimer = null;
  if (wrap && menu) {
    wrap.addEventListener("mouseenter", function () {
      if (closeTimer) { clearTimeout(closeTimer); closeTimer = null; }
      menu.style.display = "block";
      if (chevron) chevron.style.transform = "rotate(180deg)";
    });
    wrap.addEventListener("mouseleave", function () {
      closeTimer = setTimeout(function () {
        menu.style.display = "none";
        if (chevron) chevron.style.transform = "";
      }, 150);
    });
  }

  /* ---- Back-to-top ---- */
  var btt = document.querySelector('button[aria-label="返回顶部"]');
  function onScroll() {
    if (!btt) return;
    var show = window.scrollY > window.innerHeight * 0.6;
    btt.classList.toggle("opacity-100", show);
    btt.classList.toggle("translate-y-0", show);
    btt.classList.toggle("opacity-0", !show);
    btt.classList.toggle("translate-y-3", !show);
    btt.classList.toggle("pointer-events-none", !show);
    btt.classList.toggle("pointer-events-auto", show);
    btt.tabIndex = show ? 0 : -1;
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();
  if (btt) btt.addEventListener("click", function () { window.scrollTo({ top: 0, behavior: "smooth" }); });

  /* ---- 管理 (admin) — static export has no backend ---- */
  var manageBtn = Array.prototype.find.call(document.querySelectorAll("footer button, footer a"), function (b) {
    return b.textContent.indexOf("管理") !== -1;
  });
  if (manageBtn) {
    manageBtn.addEventListener("click", function (e) {
      e.preventDefault();
      alert("静态导出版本不支持后台管理，请访问 bang.fan 在线版本。");
    });
  }
})();
