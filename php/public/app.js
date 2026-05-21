(function () {
  "use strict";

  const KEY_PREFIX = "avit:me:";

  function postAction(action, data) {
    const fd = new FormData();
    fd.append("_csrf", window.AVIT.csrf);
    fd.append("_action", action);
    for (const k of Object.keys(data)) {
      if (data[k] !== undefined && data[k] !== null) fd.append(k, data[k]);
    }
    return fetch(window.AVIT.actionUrl, {
      method: "POST",
      body: fd,
      headers: { "X-Requested-With": "fetch" },
    }).then((r) => {
      if (!r.ok) throw new Error("HTTP " + r.status);
      return r.json().catch(() => ({ ok: true }));
    });
  }

  function tripSlug() {
    const wrap = document.querySelector("[data-trip-slug]");
    return wrap ? wrap.dataset.tripSlug : "";
  }

  // ---- "Je suis" selector ----
  function getMe(slug) {
    return localStorage.getItem(KEY_PREFIX + slug) || "";
  }
  function setMe(slug, value) {
    if (value) localStorage.setItem(KEY_PREFIX + slug, value);
    else localStorage.removeItem(KEY_PREFIX + slug);
    document.dispatchEvent(new CustomEvent("me-changed", { detail: value }));
  }
  function initMeSelector() {
    const sel = document.getElementById("me-selector");
    if (!sel) return;
    const slug = tripSlug();
    sel.value = getMe(slug);
    sel.addEventListener("change", () => setMe(slug, sel.value));
  }

  // ---- Share button (copies the crew link, never the admin URL) ----
  function initShareButton() {
    const btn = document.getElementById("share-btn");
    if (!btn) return;
    btn.addEventListener("click", () => {
      const urlToCopy = btn.dataset.shareUrl || window.location.href;
      navigator.clipboard.writeText(urlToCopy).then(() => {
        const txt = btn.textContent;
        btn.textContent = "🔗 Copié !";
        setTimeout(() => (btn.textContent = txt), 1500);
      });
    });
  }

  // ---- Generic copy buttons (owner panel) ----
  function initCopyButtons() {
    document.querySelectorAll("[data-copy]").forEach((btn) => {
      btn.addEventListener("click", () => {
        navigator.clipboard.writeText(btn.dataset.copy).then(() => {
          const txt = btn.textContent;
          btn.textContent = "Copié !";
          setTimeout(() => (btn.textContent = txt), 1500);
        });
      });
    });
  }

  // ---- Diet input (auto-save on blur) ----
  function initDietInputs() {
    document.querySelectorAll("[data-update-diet]").forEach((inp) => {
      let last = inp.value;
      inp.addEventListener("blur", () => {
        if (inp.disabled || inp.value === last) return;
        last = inp.value;
        inp.classList.add("opacity-60");
        postAction("update_diet", {
          _slug: inp.dataset.slug,
          id: inp.dataset.participantId,
          diet: inp.value,
        }).finally(() => inp.classList.remove("opacity-60"));
      });
      inp.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
          e.preventDefault();
          inp.blur();
        }
      });
    });
  }

  // ---- Attendance toggle ----
  function initAttendanceButtons() {
    document.querySelectorAll("[data-toggle-att]").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (btn.disabled) return;
        const cur = btn.dataset.present === "1";
        const next = !cur;
        btn.classList.add("opacity-60");
        postAction("toggle_attendance", {
          _slug: btn.dataset.slug,
          participantId: btn.dataset.participantId,
          day: btn.dataset.day,
          present: next ? "1" : "0",
        })
          .then(() => {
            btn.dataset.present = next ? "1" : "0";
            if (next) {
              btn.textContent = "✓";
              btn.className =
                "att-btn w-7 h-7 rounded-full border text-sm transition bg-sea-500 text-white border-sea-500";
            } else {
              btn.textContent = "";
              btn.className =
                "att-btn w-7 h-7 rounded-full border text-sm transition border-sea-200 text-sea-400 hover:border-sea-400";
            }
          })
          .finally(() => btn.classList.remove("opacity-60"));
      });
    });
  }

  // ---- Crew gating on participants page ----
  // Without owner rights, you can only edit YOUR OWN row (the "Je suis" one).
  function applyParticipantGating() {
    const container = document.querySelector("[data-participants]");
    if (!container) return;
    const owner = container.dataset.owner === "1";
    const me = getMe(tripSlug());

    container.querySelectorAll("[data-row-participant]").forEach((row) => {
      const editable = owner || (me && row.dataset.rowParticipant === me);
      row.querySelectorAll("[data-toggle-att], [data-update-diet]").forEach((el) => {
        el.disabled = !editable;
      });
      row.classList.toggle("opacity-50", !editable && !owner);
    });
  }

  // ---- Cook select ----
  function initCookSelects() {
    document.querySelectorAll("[data-cook-select]").forEach((sel) => {
      sel.addEventListener("change", () => {
        sel.classList.add("opacity-60");
        postAction("update_meal_cook", {
          _slug: sel.dataset.slug,
          mealId: sel.dataset.mealId,
          cookId: sel.value,
        }).finally(() => sel.classList.remove("opacity-60"));
      });
    });
  }

  // ---- Purchased checkboxes ----
  function initPurchasedCheckboxes() {
    document.querySelectorAll("[data-purchase-key]").forEach((cb) => {
      cb.addEventListener("change", () => {
        const row = cb.closest(".purchase-row");
        const next = cb.checked;
        cb.disabled = true;
        postAction("toggle_purchased", {
          _slug: cb.dataset.slug,
          itemKey: cb.dataset.purchaseKey,
          purchased: next ? "1" : "0",
        })
          .then(() => {
            if (row) {
              row.classList.toggle("opacity-50", next);
              row.classList.toggle("line-through", next);
            }
          })
          .catch(() => {
            cb.checked = !next; // rollback
          })
          .finally(() => {
            cb.disabled = false;
          });
      });
    });
  }

  document.addEventListener("DOMContentLoaded", () => {
    initMeSelector();
    initShareButton();
    initCopyButtons();
    initDietInputs();
    initAttendanceButtons();
    initCookSelects();
    initPurchasedCheckboxes();
    applyParticipantGating();
    document.addEventListener("me-changed", applyParticipantGating);
  });
})();
