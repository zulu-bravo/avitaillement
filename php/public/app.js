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
    const wrap = sel.closest("[data-trip-slug]");
    const slug = wrap?.dataset.tripSlug || "";
    sel.value = getMe(slug);
    sel.addEventListener("change", () => setMe(slug, sel.value));
  }

  // ---- Share button ----
  function initShareButton() {
    const btn = document.getElementById("share-btn");
    if (!btn) return;
    btn.addEventListener("click", () => {
      navigator.clipboard.writeText(window.location.href).then(() => {
        const txt = btn.textContent;
        btn.textContent = "🔗 Copié !";
        setTimeout(() => (btn.textContent = txt), 1500);
      });
    });
  }

  // ---- Diet input (auto-save on blur) ----
  function initDietInputs() {
    document.querySelectorAll("[data-update-diet]").forEach((inp) => {
      let last = inp.value;
      inp.addEventListener("blur", () => {
        if (inp.value === last) return;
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

  // ---- Vote buttons (rendered client-side) ----
  function renderVoteButtons() {
    document.querySelectorAll(".vote-buttons").forEach((wrap) => {
      const slug = wrap.dataset.slug;
      const targetType = wrap.dataset.voteTarget; // 'meal' | 'categoryItem'
      const targetId = wrap.dataset.targetId;
      let votes = JSON.parse(wrap.dataset.votes || "[]");

      function paint() {
        const me = getMe(slug);
        const ups = votes.filter((v) => +v.value > 0);
        const downs = votes.filter((v) => +v.value < 0);
        const myVote = me ? (votes.find((v) => v.participantId === me)?.value ?? 0) : 0;
        const score = ups.length - downs.length;
        const upClass = +myVote === 1
          ? "bg-green-100 text-green-800"
          : "text-sea-700 hover:bg-sea-50";
        const downClass = +myVote === -1
          ? "bg-red-100 text-red-800"
          : "text-sea-700 hover:bg-sea-50";
        const disabled = !me;
        wrap.innerHTML =
          '<button type="button" data-up class="px-2 py-0.5 rounded text-sm transition ' +
          upClass +
          (disabled ? " opacity-50 cursor-not-allowed" : "") +
          '">👍 ' + (ups.length || "") + '</button>' +
          '<button type="button" data-down class="px-2 py-0.5 rounded text-sm transition ' +
          downClass +
          (disabled ? " opacity-50 cursor-not-allowed" : "") +
          '">👎 ' + (downs.length || "") + '</button>' +
          (score !== 0
            ? '<span class="text-xs font-medium ' +
              (score > 0 ? "text-green-700" : "text-red-700") +
              '">' + (score > 0 ? "+" + score : score) + '</span>'
            : '');

        wrap.querySelector("[data-up]").addEventListener("click", () => doVote(1));
        wrap.querySelector("[data-down]").addEventListener("click", () => doVote(-1));
      }

      function doVote(value) {
        const me = getMe(slug);
        if (!me) {
          alert("Sélectionne ton nom dans le menu 'Je suis' en haut de la page.");
          return;
        }
        const existing = votes.find((v) => v.participantId === me);
        const next = existing && +existing.value === value ? 0 : value;
        const data = { _slug: slug, participantId: me, value: next };
        if (targetType === "meal") data.mealId = targetId;
        else data.categoryItemId = targetId;
        wrap.classList.add("opacity-60");
        postAction("vote", data)
          .then(() => {
            // update local state
            if (existing) existing.value = next;
            else votes.push({ participantId: me, value: next });
            paint();
          })
          .finally(() => wrap.classList.remove("opacity-60"));
      }

      paint();
      document.addEventListener("me-changed", paint);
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
    initDietInputs();
    initAttendanceButtons();
    initCookSelects();
    renderVoteButtons();
    initPurchasedCheckboxes();
  });
})();
