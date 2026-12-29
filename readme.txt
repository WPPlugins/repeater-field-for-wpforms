=== Repeater Fields for WPForms ===
Contributors: addonsorg
Tags: wpforms, repeater, repeater field, repeatable fields, add row
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let your visitors add as many rows as they need in WPForms: guests, products, children or jobs. Works with WPForms Lite and Pro.

== Description ==

**Repeater Fields for WPForms** repeats a group of fields. Your visitor clicks on a button, and there is a new row for the next guest, the next product or the next job. All rows arrive in one email, with a number for each one.

[youtube https://www.youtube.com/watch?v=WyLCc24C45c]

**Demo:** <https://demo.add-ons.org/demo-repeater-fields/>  
**Documentation:** <https://add-ons.org/document-wpfoms-repeater-fields-2/>  
**Pro Version:** <https://add-ons.org/plugin/repeater-field-for-wpforms-pro/>  

= Perfect for =

* The guests of a booking
* The products of an order
* The children of a family
* The jobs in an application, each with a file
* Tickets with a name for each person
* Contacts for an emergency

= Features =

* Repeat **one field or many fields** together.
* Your own title and **a number for every row**.
* Your own text for the button.
* Up to **5 rows**, or as many as you like (Pro).
* **The first rows** (Pro), and **number of rows from a field**: 4 tickets, 4 names (Pro).
* Rows can be closed and opened with a click.
* **Conditional logic** for the complete list, and inside of every row (WPForms Pro).
* **File uploads** and **payment fields** in the rows.
* Date, phone, dropdown, rating, rich text and slider in the rows, and fields in columns.
* The rows are in the email, in the entry and in the export.
* Works with our plugins Cost Calculator, Restrict Date, Email Customizer and PDF.

= How to use it =

1. Open your form in **WPForms**, and add the field **Repeater Start**.
2. Below it, add the fields that should be repeated.
3. Below them, add the field **End Repeater**.
4. Write the title of the rows in Repeater Start, and the text of the button in End Repeater.
5. Save the form, and test it once.

== Installation ==

1. In WordPress, go to **Plugins > Add Plugin**, and search for "Repeater Fields for WPForms".
2. Click on **Install Now**, and then on **Activate**. WPForms or WPForms Lite must be active too.
3. Open a form in **WPForms**.

== Screenshots ==

1. The rows on your website
2. The fields in the form builder
3. The settings of the repeater

== Frequently Asked Questions ==

= Does it work with WPForms Lite? =

Yes, with WPForms Lite and WPForms Pro.

= What is the difference to the repeater of WPForms Pro? =

This plugin also works with the free version, and it can take the number of rows from a field. Do not put one repeater into the other.

= Can I have more than one repeater in a form? =

Yes. Every repeater needs its own start and end.

= Can I use it on a form with many pages? =

Yes, but the start and the end must be on the same page.

== Changelog ==

= 1.6.0 =
* Security: The rows are now read from the form and checked on your server, field by field, like every other field of WPForms. Required fields in the rows cannot be skipped.
* Security: The address of an uploaded file from the browser is not used any more, and forbidden file types are refused.
* Security: Answers in the rows are always shown as text in the email.
* Fixed: Required, wrong emails and hidden questions in the rows.
* Fixed: Conditional logic inside of the rows.
* Fixed: Calendar, phone, modern dropdown, rich text, slider and upload box in new rows.
* Fixed: Prices in the rows and the total of the form.
* Fixed: Two repeaters in one form, and the order of the fields in the email.
* Fixed: The names of the builder fields "Repeater Start" and "End Repeater" were on the page, and an empty column was in the export.
* New: The limit of the rows is also checked on your server.
* New: The export has one column for the complete list.
* Improved: The files are only loaded on pages with a repeater.

= 1.5.4 =
- Added: Limit

= 1.5.3 =
- Added: Field webhook

= 1.5.0 =
- Fixed: Save option Initial Rows = 0

= 1.4.9 =
- Fixed: Checkbox

= 1.4.8 =
- Fixed: view entries

= 1.4.7 =
- Changed: Format style value

= 1.4.6 =
- Added: added hook fiter

= 1.4.2 =
- Fixed: Phone field

= 1.4.1 =
- Fixed: Show textarea hidden

= 1.4.0 =
- Fixed: Compatible with WPForms 1.8.9

= 1.3.6 =
- Fixed: Not Working with conditional hide

= 1.3.4 =
- Fixed: Purchase code

= 1.3.4 =
- Fixed: map field

= 1.2.2 =
- Fixed: Smaill problem

= 1.2.0 =
- Add: Support Date/time field
= 1.1.7 =
- Fixed: Condition logic
= 1.0 =
- Version 1.0 Initial Release
