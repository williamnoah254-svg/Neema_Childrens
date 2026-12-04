<?php
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, max-age=0');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Website content editor | Neema Children's Centre</title>
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #FFF9F0; color: #222831; font-family: Arial, sans-serif; }
    header { background: #FFFFFF; border-bottom: 3px solid #ED1E79; padding: 18px 24px; }
    header a { color: #1B2A4A; font-size: 20px; font-weight: 700; text-decoration: none; }
    main { max-width: 980px; margin: 32px auto; padding: 0 20px 48px; }
    h1, h2 { color: #1B2A4A; }
    .intro, .notice, .page-panel { background: #FFFFFF; border-radius: 8px; padding: 20px; margin-bottom: 18px; }
    .page-panel summary { color: #1B2A4A; font-size: 20px; font-weight: 700; cursor: pointer; }
    .notice { border-left: 4px solid #ED1E79; line-height: 1.6; }
    label { display: block; color: #1B2A4A; font-weight: 700; margin: 18px 0 7px; }
    textarea { display: block; width: 100%; min-height: 76px; padding: 11px; border: 1px solid #CBD2D9; border-radius: 5px; color: #222831; font: inherit; line-height: 1.5; resize: vertical; }
    textarea:focus { outline: 2px solid #ED1E79; border-color: #ED1E79; }
    .field-help { color: #596579; font-size: 13px; margin-top: 5px; }
    .toolbar { position: sticky; bottom: 12px; z-index: 2; display: flex; align-items: center; flex-wrap: wrap; gap: 14px; margin: 24px 0; padding: 12px; background: #FFF9F0; border-radius: 6px; }
    button { border: 0; border-radius: 6px; padding: 12px 20px; background: #ED1E79; color: #FFFFFF; font-size: 15px; font-weight: 700; cursor: pointer; }
    button:hover { background: #C4125F; }
    button:disabled { opacity: .65; cursor: wait; }
    #status { font-weight: 700; }
    .empty { color: #596579; }
    @media (max-width: 600px) { main { margin-top: 20px; } .intro, .notice, .page-panel { padding: 16px; } }
  </style>
</head>
<body>
  <header><a href="../index.html">Neema Children's Centre</a></header>
  <main>
    <h1>Website content editor</h1>
    <div class="intro"><p>Update approved page headings and paragraphs here. Changes appear on the public website after you save.</p></div>
    <div class="notice"><strong>Before using this page:</strong> protect the <code>content-admin</code> folder with a username and password in DirectAdmin's Password Protected Directories / Directory Privacy setting. This editor refuses to save unless that protection is active. Do not share the login publicly.</div>
    <div id="editor"><p class="empty">Loading page text…</p></div>
    <div class="toolbar"><button id="save-button" type="button" disabled>Save changes</button><span id="status" role="status" aria-live="polite"></span></div>
    <p class="field-help">The editor changes plain text only. Photos, buttons, links, forms, legal and safeguarding pages, the header, footer and layout stay as they are.</p>
  </main>
  <script>
    (function () {
      "use strict";
      var pageFiles = [
        ["index.html", "Home"], ["about.html", "About us"],
        ["programmes.html", "Programmes"], ["gallery.html", "Gallery"],
        ["get_involved.html", "Get involved"], ["updates.html", "Updates"],
        ["donate.html", "Donate"], ["contact.html", "Contact"]
      ];
      var editor = document.getElementById("editor");
      var saveButton = document.getElementById("save-button");
      var status = document.getElementById("status");
      var fieldsByPage = {};

      function addPage(file, title, saved) {
        return fetch("../" + file, { cache: "no-store" }).then(function (response) {
          if (!response.ok) throw new Error("Could not load " + file);
          return response.text();
        }).then(function (html) {
          var doc = new DOMParser().parseFromString(html, "text/html");
          var main = doc.querySelector("main");
          if (!main) return;
          var panel = document.createElement("details");
          panel.className = "page-panel";
          var heading = document.createElement("summary");
          heading.textContent = title;
          panel.appendChild(heading);
          fieldsByPage[file] = {};
          var counts = {};

          main.querySelectorAll("h1, h2, h3, h4, p").forEach(function (element) {
            if (element.children.length > 0) return;
            var tag = element.tagName.toLowerCase();
            counts[tag] = (counts[tag] || 0) + 1;
            var key = tag + ":" + (counts[tag] - 1);
            var original = element.textContent.trim();
            if (!original) return;
            var label = document.createElement("label");
            label.textContent = tag.toUpperCase() + " — " + original.slice(0, 90) + (original.length > 90 ? "…" : "");
            var input = document.createElement("textarea");
            input.maxLength = 1200;
            input.setAttribute("aria-label", title + " " + tag + " text");
            input.value = saved[file] && typeof saved[file][key] === "string" ? saved[file][key] : original;
            var help = document.createElement("div");
            help.className = "field-help";
            help.textContent = "Plain text · max 1,200 characters";
            label.htmlFor = file.replace(/[^a-z0-9]/gi, "-") + "-" + key.replace(":", "-");
            input.id = label.htmlFor;
            fieldsByPage[file][key] = input;
            panel.appendChild(label);
            panel.appendChild(input);
            panel.appendChild(help);
          });
          editor.appendChild(panel);
        });
      }

      fetch("save.php", { cache: "no-store" }).then(function (response) {
        if (response.status === 403) throw new Error("Protect the content-admin folder with DirectAdmin Directory Privacy, then sign in again.");
        if (!response.ok) throw new Error("The editor could not load saved content.");
        return response.json();
      }).then(function (data) {
        var saved = data.pages || {};
        editor.textContent = "";
        return Promise.all(pageFiles.map(function (page) { return addPage(page[0], page[1], saved); }));
      }).then(function () {
        saveButton.disabled = false;
        status.textContent = "Ready to edit.";
      }).catch(function (error) {
        editor.textContent = "";
        var message = document.createElement("p");
        message.className = "empty";
        message.textContent = error.message;
        editor.appendChild(message);
        status.textContent = "";
      });

      saveButton.addEventListener("click", function () {
        var pages = {};
        Object.keys(fieldsByPage).forEach(function (file) {
          pages[file] = {};
          Object.keys(fieldsByPage[file]).forEach(function (key) {
            pages[file][key] = fieldsByPage[file][key].value.trim();
          });
        });
        saveButton.disabled = true;
        status.textContent = "Saving…";
        fetch("save.php", {
          method: "POST",
          headers: { "Content-Type": "application/json", "Accept": "application/json" },
          body: JSON.stringify({ pages: pages })
        }).then(function (response) {
          return response.json().then(function (data) {
            if (!response.ok || !data.success) throw new Error(data.message || "Could not save changes.");
            return data;
          });
        }).then(function () {
          status.textContent = "Saved. Refresh the public page to see the changes.";
        }).catch(function (error) {
          status.textContent = error.message;
        }).finally(function () {
          saveButton.disabled = false;
        });
      });
    })();
  </script>
</body>
</html>