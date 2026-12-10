=== Checkout Field Editor (Checkout Manager) for WooCommerce - Lumo Lite ===
Contributors: nexuvibe, mehdijabin, mansourjabin
Tags: woocommerce, checkout, checkout fields, billing, shipping
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 8.0
WC tested up to: 10.9

Edit WooCommerce checkout fields with a drag and drop builder. Change billing, shipping and additional fields without writing code.

== Description ==

**Customize your WooCommerce checkout fields effortlessly with a visual drag-and-drop builder.**

Lumo Checkout Form Builder Lite is a professional, lightweight tool designed for store managers who need full control over their WooCommerce checkout experience. The default WooCommerce checkout rarely fits every store perfectly. With this plugin, you can easily add, rename, reorder, or hide billing, shipping, and additional fields without touching a single line of code.

Whether you need to shorten your checkout for better conversion rates or collect specific information from your customers, Lumo Checkout Form Builder gives you a simple, fast, and completely visual admin panel to make it happen.

**Why choose Lumo Checkout Form Builder?**

* **Visual Drag & Drop:** Rearrange your checkout fields instantly. Just drag the field you want and drop it where you need it.
* **Full Field Control:** Add new fields, rename existing labels, change placeholder text, and toggle whether a field is required or optional.
* **Clean Up Your Checkout:** Hide unnecessary default WooCommerce fields to create a frictionless, high-converting checkout flow.
* **Essential Field Types:** Supports text, email, phone, textarea, select (dropdowns), checkbox, and radio buttons.
* **Seamless Integration:** Custom field values are automatically displayed on the WooCommerce order screen and included in order emails.
* **Future-Proof:** Fully compatible with the classic WooCommerce checkout, the new WooCommerce Checkout Block, and High-Performance Order Storage (HPOS).
* **Privacy First:** This plugin runs entirely on your server and does not send checkout data to any external service.

**Unlock Ultimate Power with the Pro Edition**

While this free Lite edition gives you everything you need to organize a standard checkout, growing stores often require more advanced data collection and logic. 

The **Full Edition** takes your checkout customization to the next level by adding:

* **Advanced Field Types:** File uploads, date and time pickers, number fields, password fields, hidden fields, multiselect dropdowns, and a group of checkboxes.
* **Conditional Logic:** Show or hide specific checkout fields dynamically based on what the customer selects in other fields.
* **Product Fields:** Ask an extra question only when that product is in the cart. Other orders never see it.
* **Seamless Upgrade:** Both editions store fields in the exact same database structure. You can upgrade from Lite to Pro instantly without losing your work or rebuilding your forms.

Ready to build the perfect high-converting checkout?
👉 **[Upgrade to Lumo Advanced WooCommerce Checkout Field Editor Pro](https://lumowp.com/product/lumo-advanced-woocommerce-checkout-field-editor-plugin/)**

== Installation ==

1. Install and activate WooCommerce.
2. Upload this plugin through Plugins > Add New, or copy the folder to `/wp-content/plugins/`, then activate it.
3. Open Lumo WP > Checkout Form Builder Lite.
4. Edit the fields and press Save Changes.
5. Open the store checkout and confirm the form.

== Frequently Asked Questions ==

= Does this replace the WooCommerce checkout page? =

No. WooCommerce still runs the checkout. This plugin changes the fields on that checkout: their order, labels, placeholders, required state, and whether they are shown. Open Lumo WP > Checkout Form Builder Lite, edit Billing Fields, Shipping Fields, or Additional Fields, then press Save Changes.

= What can the free checkout field editor change? =

The free edition edits billing, shipping, and additional checkout fields. Open Edit Field to choose Full width (100%) or Half width (50%); the fields stack on small screens. You can drag fields into a new order, place a field on half a row or the full row, add a field, copy it, rename it, or delete it. You can also turn a field off so shoppers do not see it. Field types in this edition are text, email, phone, textarea, select, a single checkbox, and radio buttons.

= Which field types are included for free, and which need the full edition? =

Free field types are text, email, phone, textarea, select, checkbox, and radio. Select and radio fields include an options list. The full edition adds file upload, date, time, number, password, hidden fields, multi-select, and a group of checkboxes. Those extra types are not in this free plugin.

= Can I hide Company, the second address line, or order notes? =

Yes. Each field has a show/hide control. Turning it off removes that field from classic checkout and from the WooCommerce Checkout block. Country stays on the block, because WooCommerce uses it to load the rest of the address form. For the most complete control over every field, use the Create Classic Checkout Page button under General Settings.

= Does this work with the Checkout block and High-Performance Order Storage? =

Yes. It works with classic checkout, created with the `[woocommerce_checkout]` shortcode, and with the WooCommerce Checkout block. Custom field values are stored as order meta, so they also work when High-Performance Order Storage (HPOS) is enabled. WooCommerce 8.0 or newer is required.

= Where do the customer's extra answers appear? =

Custom answers are saved on the WooCommerce order. On the order screen they appear in the Custom Checkout Fields box. The same values are added to WooCommerce order emails, in both HTML and plain text. Default WooCommerce fields, such as the normal order notes field, stay in their usual place.

= Can I make a field required, change its label, or format the phone number? =

Yes. Open a field and you can change its type, label, placeholder, default value, and whether it is required. Phone fields also accept a format such as `09##-###-####`, where `#` means a digit. There is a separate option, Disable Auto-Save, for a field that should not be remembered between page refreshes. Use that for temporary or sensitive answers.

= Can I show a field only for one product, or only after another answer? =

Not in this free edition. Those are full-edition tools. A product field appears only when that product is in the cart, so other orders never see the question. A conditional rule shows a field only after a chosen answer. If the customer does not give that answer, the field stays off the form. See the [Lumo Advanced WooCommerce Checkout Field Editor](https://lumowp.com/product/lumo-advanced-woocommerce-checkout-field-editor-plugin/).

= Can customers upload a file or choose a delivery date at checkout? =

Not with this free plugin. File upload and date and time fields are part of the full edition. With file upload, the customer attaches a file during checkout and you open that file from the order screen. Date, time, number, password, hidden, multi-select, and grouped checkbox fields are also full-edition field types.

= If I upgrade later, do I have to rebuild the checkout form? =

No. Both editions store the checkout fields in the same place. Deactivate this free plugin, then activate the full edition. The fields you already saved stay in place. Keep only one of the two plugins active. You can also export the field setup as JSON from General Settings and import that file on another site.

== Screenshots ==

1. Drag and drop builder for billing, shipping, and additional WooCommerce checkout fields.
2. Checkout field editor with drag and drop, classic and block checkout, conditional logic, and pro tools.
3. Works with classic checkout and the WooCommerce checkout block. Show, hide, or remove fields.
4. Conditional fields in the full edition. Show or hide a checkout field based on the customer's answer.
5. Full edition: file upload at checkout, and fields that appear only for a selected product.

== Changelog ==

= 1.4.6 =

* Fixed - Preserved shipping-provider city selectors and address refresh behavior when editing checkout fields.


= 1.4.5 =
* National ID fields from the full edition are excluded from automatic field persistence; existing saved configurations remain intact.

= 1.4.4 =
* Saved field requirements and order remain consistent after country changes and checkout refreshes.
* Disabled country controls retain the country needed for shipping and tax calculations.
* Billing and shipping keep their own labels, placeholders and optional phone settings.

= 1.4.2 =
* Escaped required-address field notices and added translation guidance for field labels.

= 1.4.1 =
* Improved narrow-screen navigation, field action buttons and long-label handling in the editor.
* Fixed the setup guide icon contrast, sidebar alignment and long field keys in editor headers.
* Made field action buttons accessible by keyboard with descriptive labels.

= 1.4.0 =
* Fixed native billing country and delivery address handling with customized checkout fields.
* Fixed Checkout Block custom answers being omitted from orders and order details.
* Preserved saved answers during partial Checkout Block edits and deferred required-field checks until submission.
* Prevented custom labels from overwriting the customer's native address information.
* Preserved existing full-edition field settings when saving the free edition.
* Kept zero and multiple-choice answers visible, and prevented repeated menu icon updates from slowing the dashboard.

= 1.3.1 =
* Fixed horizontal drag resizing in RTL and LTR, second-column expansion and saved half/full widths.

= 1.3.0 =
* Added an explicit full-width / half-width field selector and fixed drag resizing.
* Fixed saved widths on classic and block checkout, including native address fields.
* Fixed mobile field stacking and updated the settings screen with the Lumo sidebar and save bar.
* Fixed the header save action for general settings and preserved the Full Edition information tab.
* Updated the Blocks filter API and hid editor templates until the form builder is ready.

= 1.2.4 =
* Prevent repeated menu icon style updates from triggering their own observer.
* Compatibility checked with WordPress 7.2 RC3.

= 1.2.3 =
* The Full Edition tab shows each extra tool as its own checkout scene: a product question, a file on the order, extra field types, and a field that appears only when the answer needs it.

= 1.2.2 =
* General Settings and the other section tabs open again in the field builder.

= 1.2.1 =
* This free edition only includes the field tools it actually provides. File upload, extra field types, product fields and conditional rules are not part of this plugin.
* Field settings are cleaned before they are saved, and checkout values are cleaned before they are stored.

= 1.2.0 =
* Renamed to Lumo Checkout Form Builder Lite.
* This free edition no longer lists field types it does not include, and it does not ask for a license key.

= 1.1.4 =
* The Full Edition tab now shows a side-by-side checkout, so the extra tools are easy to see.

= 1.1.3 =
* Added a Full Edition tab that explains product fields, file upload, extra field types and conditional rules.

= 1.1.1 =
* Turning a field off in the editor now hides that default field on the checkout block as well as classic checkout. Country stays on the block, because WooCommerce needs it to load the address form.

= 1.0.0 =
* Initial release. Drag and drop editor for billing, shipping and additional checkout fields, with the basic field types.
