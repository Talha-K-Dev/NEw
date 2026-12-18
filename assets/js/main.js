(function () {
  // Mobile nav
  var btn = document.querySelector(".nav-toggle");
  var nav = document.getElementById("main-nav");
  if (btn && nav) {
    btn.addEventListener("click", function () {
      var open = nav.classList.toggle("open");
      btn.setAttribute("aria-expanded", open ? "true" : "false");
    });
  }
  var y = document.getElementById("year");
  if (y) y.textContent = new Date().getFullYear();

  // Menu cards
  var grid = document.getElementById("menu-grid");
  if (grid && window.FO) {
    var html = "";
    FO.products.filter(function (p) { return !p.quote; }).forEach(function (p) {
      var price = p.unit ? "$" + p.price + " <small>/ " + p.unit + "</small>" : "$" + p.price;
      html += '<article class="menu-card" id="' + (p.id === "cups" ? "cups" : "item-" + p.id) + '">' +
        '<img src="' + p.img + '" alt="' + p.name + ' from Fig &amp; Olive Charcuterie" width="800" height="580" loading="lazy">' +
        '<div class="body"><h3>' + p.name + '</h3><p class="tagline">' + p.tagline + '</p>' +
        '<p class="desc">' + p.desc + '</p>' +
        '<div class="meta"><span class="price">' + price + '</span><span>' + p.serves + '</span></div>' +
        '<a class="btn btn-outline" href="order.html?item=' + p.id + '">Choose option</a></div></article>';
    });
    grid.innerHTML = html;
  }
})();
