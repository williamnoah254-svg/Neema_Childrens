# Neema_Childrens

## Custom website content editor

The editor lets an authorised editor update plain headings and paragraphs on the Home, About, Programmes, Gallery, Get Involved, Updates, Donate, and Contact pages. It does not edit the shared header or footer, page layout, images, buttons, links, forms, or legal and safeguarding pages.

### Enable it on HostAfrica

1. Commit and push the website changes, then use DirectAdmin Git to Fetch and Deploy them to the domain's `public_html` folder.
2. In DirectAdmin, open **Password Protected Directories** (sometimes called **Directory Privacy**).
3. Protect `domains/neemachildrenscentre.org/public_html/content-admin` and create a separate username and password for the editor.
4. Visit `https://neemachildrenscentre.org/content-admin/` and sign in with that editor login.
5. Edit the text and select **Save changes**. Refresh the public page to see the update.

Saved text is stored in `domains/neemachildrenscentre.org/content-live.json`, outside `public_html` and outside the Git repository. Future Git deployments therefore do not replace editor changes. The public site reads the saved text through `content-feed.php`.

If the editor says the folder must be protected, finish step 3. If saving reports a server write-permission error, ask HostAfrica support to allow the website's PHP process to create and update `content-live.json` in the domain directory above `public_html`.