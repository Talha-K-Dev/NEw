(function () {
  var FO = window.FO;
  var form = document.getElementById("order-form");
  if (!form || !FO) return;

  var $ = function (id) { return document.getElementById(id); };
  var itemSel = $("item"), qty = $("qty"), townSel = $("town"), dateIn = $("date");
  var payBtn = $("pay-btn"), reviewBtn = $("review-btn");
  var reviewed = false;
  var money = function (n) { return "$" + n.toFixed(2).replace(/\.00$/, ""); };
  var byId = function (id) { return FO.products.filter(function (p) { return p.id === id; })[0]; };

  // Fill selects
  FO.products.forEach(function (p) {
    var o = document.createElement("option");
    o.value = p.id;
    o.textContent = p.name + (p.quote ? " (custom quote)" : " — $" + p.price + (p.unit ? " per " + p.unit : ""));
    itemSel.appendChild(o);
  });
  FO.towns.forEach(function (t) {
    var o = document.createElement("option"); o.value = t; o.textContent = t + ", CT"; townSel.appendChild(o);
  });

  // Earliest date
  var d = new Date(); d.setDate(d.getDate() + FO.leadDays);
  var iso = function (x) { return x.getFullYear() + "-" + String(x.getMonth() + 1).padStart(2, "0") + "-" + String(x.getDate()).padStart(2, "0"); };
  dateIn.min = iso(d);
  var maxD = new Date(); maxD.setMonth(maxD.getMonth() + 6); dateIn.max = iso(maxD);

  // Preselect from ?item=
  var params = new URLSearchParams(location.search);
  if (params.get("item") && byId(params.get("item"))) itemSel.value = params.get("item");
  if (params.get("cancelled")) showAlert("page-alert", "ok", "Your payment was cancelled and you have not been charged. Your details are below if you’d like to try again.");

  function showAlert(id, kind, msg) {
    var el = $(id); el.className = "alert show alert-" + kind; el.textContent = msg;
  }
  function hideAlert(id) { $(id).className = "alert"; }

  function current() {
    var p = byId(itemSel.value);
    var q = parseInt(qty.value, 10) || 0;
    return { p: p, q: q };
  }

  function updateItemUI() {
    var c = current(), p = c.p;
    $("qty-field").style.display = p && p.quote ? "none" : "";
    if (p && !p.quote) {
      qty.min = p.min;
      if (c.q < p.min) qty.value = p.min;
      $("qty-hint").textContent = p.min > 1 ? "Minimum " + p.min + " cups per order" : "";
    } else { $("qty-hint").textContent = ""; }
    payBtn.textContent = p && p.quote ? "Send quote request" : "Continue to online payment";
    $("pay-note").textContent = p && p.quote
      ? "We’ll reply with a quote and a secure payment link."
      : "Review your booking details to continue.";
    reviewed = false; payBtn.disabled = true;
    renderSummary();
  }

  function renderSummary() {
    var c = current(), p = c.p;
    if (!p) {
      $("sum-img").src = "assets/img/thumb-boards.jpg";
      $("sum-name").textContent = "Your charcuterie order";
      $("sum-desc").textContent = "Selected items and delivery details appear here.";
      $("sum-subtotal").textContent = "Pending"; $("sum-delivery").textContent = "Pending"; $("sum-total").textContent = "To be confirmed";
      return;
    }
    $("sum-img").src = p.img;
    $("sum-name").textContent = p.quote ? p.name : (p.unit ? c.q + " × " + p.name : (c.q > 1 ? c.q + " × " : "") + p.name);
    var bits = [p.serves];
    if (dateIn.value) bits.push(new Date(dateIn.value + "T12:00").toLocaleDateString(undefined, { weekday: "short", month: "short", day: "numeric" }));
    if ($("time").value) bits.push($("time").value);
    if (townSel.value) bits.push(townSel.value + ", CT");
    $("sum-desc").textContent = bits.join(" • ");
    if (p.quote) {
      $("sum-subtotal").textContent = "Custom quote"; $("sum-delivery").textContent = "Custom quote"; $("sum-total").textContent = "We’ll confirm";
      return;
    }
    var sub = p.price * Math.max(c.q, p.min);
    $("sum-subtotal").textContent = money(sub);
    $("sum-delivery").textContent = FO.deliveryFee ? money(FO.deliveryFee) : "Included";
    $("sum-total").textContent = money(sub + FO.deliveryFee);
  }

  function validate() {
    var ok = true, first = null;
    form.querySelectorAll(".field").forEach(function (f) { f.classList.remove("has-error"); });
    var fail = function (id, msg) {
      var el = $(id), f = el.closest(".field"); f.classList.add("has-error");
      if (msg) f.querySelector(".field-error").textContent = msg;
      ok = false; if (!first) first = el;
    };
    ["name", "phone", "address", "item", "time", "town"].forEach(function (id) { if (!$(id).value.trim()) fail(id); });
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test($("email").value.trim())) fail("email");
    if ($("phone").value.replace(/\D/g, "").length < 10) fail("phone", "Please enter a 10-digit phone number.");
    if (!/^\d{5}$/.test($("zip").value.trim())) fail("zip");
    var g = parseInt($("guests").value, 10); if (!(g >= 1)) fail("guests");
    if (!dateIn.value || dateIn.value < dateIn.min || dateIn.value > dateIn.max) fail("date", "Please choose a date from " + new Date(dateIn.min + "T12:00").toLocaleDateString() + " onward.");
    var c = current();
    if (c.p && !c.p.quote && (!(c.q >= c.p.min) || c.q > 200)) fail("qty", c.p.min > 1 ? "Minimum " + c.p.min + " per order." : "Please enter a quantity.");
    if (first) first.focus();
    return ok;
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    hideAlert("summary-alert");
    renderSummary();
    if (!validate()) { reviewed = false; payBtn.disabled = true; return; }
    reviewed = true; payBtn.disabled = false;
    $("pay-note").textContent = current().p.quote ? "Looks good. Send your request when ready." : "Looks good. You’ll be taken to our secure checkout.";
    if (window.innerWidth < 980) payBtn.scrollIntoView({ behavior: "smooth", block: "center" });
    payBtn.focus({ preventScroll: window.innerWidth >= 980 });
  });

  form.addEventListener("input", function (e) {
    if (e.target === itemSel) return;
    if (reviewed) { reviewed = false; payBtn.disabled = true; $("pay-note").textContent = "Details changed. Please review again."; }
    renderSummary();
  });
  itemSel.addEventListener("change", updateItemUI);

  payBtn.addEventListener("click", function () {
    if (!reviewed || !validate()) return;
    var c = current();
    var data = Object.fromEntries(new FormData(form).entries());
    var endpoint = c.p.quote ? "api/quote.php" : "api/checkout.php";
    var label = payBtn.textContent;
    payBtn.disabled = true; payBtn.textContent = c.p.quote ? "Sending…" : "Opening secure checkout…";
    hideAlert("summary-alert");

    fetch(endpoint, { method: "POST", headers: { "Content-Type": "application/json", "Accept": "application/json" }, body: JSON.stringify(data) })
      .then(function (r) {
        var ct = r.headers.get("content-type") || "";
        if (ct.indexOf("application/json") === -1) throw new Error("offline");
        return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || "Something went wrong."); return j; });
      })
      .then(function (j) {
        if (j.url) { location.href = j.url; return; }
        showAlert("summary-alert", "ok", j.message || "Thank you! We’ve received your request and will be in touch shortly.");
        form.reset(); updateItemUI();
      })
      .catch(function (err) {
        var msg = err.message === "offline" || err.message === "Failed to fetch"
          ? "Online checkout isn’t available right now. Please call or text (203) 940-9724 and we’ll take your order."
          : err.message;
        showAlert("summary-alert", "error", msg);
        payBtn.disabled = false; payBtn.textContent = label;
      });
  });

  updateItemUI();
})();
