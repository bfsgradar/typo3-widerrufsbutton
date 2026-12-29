# EU withdrawal button for TYPO3

Electronic withdrawal function for TYPO3 websites that conclude contracts with consumers online, such as shops, course bookings, memberships and subscriptions: footer link, accessible form, storage with a timestamp and an immediate acknowledgement of receipt by email. It is based on Article 11a of the Consumer Rights Directive 2011/83/EU (added by [Directive (EU) 2023/2673](https://eur-lex.europa.eu/eli/dir/2023/2673/oj)), in Germany § 356a BGB.

For TYPO3 13.4 and 14.3, PHP 8.2 or later, GPL-2.0-or-later. *[Deutsche Fassung](README.md)*

![Withdrawal form in German with fields for name, order or contract number, email and scope, and the button “Widerruf bestätigen” (confirm withdrawal)](docs/formular.png)

The frontend texts come in German and English, chosen by the site language. The labels of the settings and the content element are in German. You can add other languages with `locallangXMLOverride`; the [labels in all 24 official EU languages](https://github.com/bfsgradar/widerrufsbutton/blob/main/README.en.md#labels-in-all-24-official-languages) are listed in our main repository. **National law can require other words or further details**, so check it for each country you sell to.

## Setup

```sh
composer require bfsgradar/typo3-widerrufsbutton
vendor/bin/typo3 extension:setup
```

1. **Add the site set:** put `bfsgradar/widerrufsbutton` under `dependencies` in the `config.yaml` of your site, or select it in the site configuration in the backend.
2. **Create the page:** add a page with the content element “Widerrufsbutton” (in the forms group). Give the element a heading and set its type to H1 if your layout does not already output the page title as H1.
3. **Site settings** (category “Widerrufsbutton”): `widerruf.seite` is the UID of that page, `widerruf.firma` the name of your company and `widerruf.mailAn` the address for internal notifications. Optional: `widerruf.zeitzone` (default `Europe/Berlin`) and `widerruf.limit`.
4. **Output the footer link on every page** in your Fluid template:

```html
<f:cObject typoscriptObjectPath="lib.widerrufslink" />
```

The sender address is `MAIL/defaultMailFromAddress`. Behind a reverse proxy, `SYS/reverseProxyIP` must be correct, otherwise the rate limit treats all customers as one address.

## Open cases

All withdrawals are stored on the form page and can be read in the backend module “List” (“Records” in version 14). There is also a command that works in the scheduler:

```sh
vendor/bin/typo3 widerrufsbutton:liste                             # all withdrawals
vendor/bin/typo3 widerrufsbutton:liste --offen                     # without acknowledgement, exit code 1 if there are any
vendor/bin/typo3 widerrufsbutton:liste --bestaetigen=17            # send the acknowledgement (again)
vendor/bin/typo3 widerrufsbutton:liste --loeschen-aelter-als=1095  # days, according to your retention policy
```

## Design decisions

- **Store first, then send the email.** If storing fails, the customer sees an error. If only the email fails, the withdrawal is kept and the page does not promise an email that will not arrive. With a mail queue (`transport_spool_type`), the extension cannot detect later failures.
- **No session and no token.** The withdrawal works even if the page has been open for a long time. The form needs no login and does nothing on behalf of an account.
- **Unknown order numbers are accepted.** A typo must not prevent a withdrawal.
- **Suspected spam deletes nothing.** The honeypot and the limit (10 per IP address and hour) only stop the automatic email. **You have to review and acknowledge these cases yourself without delay.**
- **Personal data:** mention the table `tx_widerrufsbutton_widerruf` in your privacy policy and retention policy, and give read access only to the user groups that handle withdrawals. The IP address is stored only as a hash.

## Tested

On 26 December 2026 with TYPO3 13.4.42 and 14.3.14 (Composer, PHP 8.3, SQLite; setup and submission with 13.4 also on MariaDB 11): form, error messages and success page at 320 and 1280 px with axe (only remark: missing H1, see step 2), German and English texts, mail failure, database failure, rate limit, HTML in the input fields, backend list. Not tested: installation without Composer, PostgreSQL, multi-domain setups.

Our free [checker](https://bfsgradar.de/tools/widerrufsbutton-pruefen?utm_source=github#check-en) tests your public page and recognises the labels in all 24 languages.

## Cancellation button

For subscriptions and other ongoing contracts, German law also requires a cancellation button (§ 312k BGB): [bfsgradar/typo3-kuendigungsbutton](https://github.com/bfsgradar/typo3-kuendigungsbutton).

## Note

Technical template without warranty, not legal advice. Maintained by [BFSG-Radar](https://bfsgradar.de/?utm_source=github). Please report bugs as an issue.
