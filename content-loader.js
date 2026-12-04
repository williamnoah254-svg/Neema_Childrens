(function () {
  "use strict";
  var pageName = window.location.pathname.split("/").pop() || "index.html";
  var editablePages = ["index.html", "about.html", "programmes.html", "gallery.html", "get_involved.html", "updates.html", "donate.html", "contact.html"];
  if (editablePages.indexOf(pageName) === -1) return;
  fetch("content-feed.php", { cache: "no-store" })
    .then(function (response) { if (!response.ok) return null; return response.json(); })
    .then(function (content) {
      if (!content || !content[pageName]) return;
      var counters = {};
      document.querySelectorAll("main h1, main h2, main h3, main h4, main p").forEach(function (element) {
        if (element.children.length > 0) return;
        var tag = element.tagName.toLowerCase();
        counters[tag] = (counters[tag] || 0) + 1;
        var key = tag + ":" + (counters[tag] - 1);
        if (typeof content[pageName][key] === "string") element.textContent = content[pageName][key];
      });
    })
    .catch(function () { /* Keep original text if saved content is unavailable. */ });
})();