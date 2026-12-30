# Magento 2 Promo Mass Actions

Free Magento 2 module from M-Connect Media. It adds Enable, Disable, Delete and Duplicate mass actions to the Cart Price Rules and Catalog Price Rule grids, so you can switch a whole set of promotions on or off in one step instead of opening each rule.

- Product page: [mconnectmedia.com/magento-2-promo-mass-actions.html](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)
- Background and manual options: [Magento cart price rules mass action](https://www.mconnectmedia.com/blog/magento-cart-price-rules-mass-action/)

## The problem

Marketing > Cart Price Rules and Marketing > Catalog Price Rule have no checkboxes. Both are older layout grids, and Magento never gave them mass actions. After a sale you open every rule, set Active to No, save, go back and find the next one. Deleting old test rules works the same way, one rule and one confirm at a time. There is no copy button either, so next year's version of a rule is typed again by hand.

Magento 2.4.9 added catalog rule controllers named `MassActivate`, `MassDeactivate` and `MassDelete`, but no grid uses them, and they do not exist in 2.4.4 to 2.4.8. Cart rules have nothing.

## What this module does

- Adds a checkbox column, Select All and an Actions menu to both grids, with four actions: **Enable**, **Disable**, **Delete** and **Duplicate**.
- Every action opens a confirm dialog first. The Delete dialog says the delete cannot be undone.
- Changes go through the same Magento models the rule edit page uses: `Magento\SalesRule\Model\Rule` for cart rules and `CatalogRuleRepositoryInterface` for catalog rules. Coupon codes stay in sync, catalog rule rows are reindexed the way Magento does it on save, and plugins or observers from other modules still run.
- After Enable, Disable or Delete on catalog rules, the module sets the same `catalog_rules_dirty` flag Magento sets on save, so the grid shows the usual "Apply Rules" notice.
- **Duplicate** creates an inactive copy named "<rule name> (copy)" with the same conditions, actions, websites, customer groups, dates, priority and discount settings. Cart rule copies also get the store labels, and their Uses counter starts at 0.
- A copy of a Specific Coupon rule gets a new code: `TEST10` becomes `TEST10-COPY` (then `TEST10-COPY2` and so on if that code is taken). Auto generated coupons are not copied; generate new ones on the copy.
- If a rule has a condition from an extension that was removed, Magento cannot load that condition. Disable keeps it in the database. Enable and Duplicate leave the rule unchanged and tell you why, because it would otherwise apply without the condition.
- Rules that are already in the requested state are skipped and counted in the message ("1 rule(s) were already active.").
- Each action has its own admin role resource, so you can let a marketing user enable and disable rules without letting them delete any.
- A limit of 50 rules per action (configurable) keeps one request short. Saving a catalog rule takes about a second on a mid-size store, so raise it only if your PHP time limit allows.
- Writes one line per action to `var/log/mconnect_promo_mass_actions.log`: admin username, action, rule IDs and the result.

<!-- mcm-screenshots:start -->
## Video guide

[![Promo Mass Actions for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Promo Mass Actions for Magento 2: Checkboxes and an Actions menu on Cart Price Rules](docs/cart-rules-grid-actions.png)
*Checkboxes and an Actions menu on Cart Price Rules* The module adds row checkboxes and an Actions menu with Enable, Disable, Duplicate and Delete to the Cart Price Rules grid, so you can change many promotions in one step.

![Promo Mass Actions for Magento 2: Delete asks first](docs/delete-confirm.png)
*Delete asks first* Every action opens a confirm dialog before anything changes. For Delete the dialog says plainly that it cannot be undone.

![Promo Mass Actions for Magento 2: Duplicate makes an inactive copy](docs/duplicate-result.png)
*Duplicate makes an inactive copy* Duplicate copies a rule with its conditions, discount, labels and groups. The copy gets (copy) in its name, a -COPY coupon code and starts inactive.

![Promo Mass Actions for Magento 2: The same actions for Catalog Price Rules](docs/catalog-rules-disabled.png)
*The same actions for Catalog Price Rules* Catalog Price Rules get the same menu. After a change, Magento's own notice reminds you to apply the rules so prices update.

![Promo Mass Actions for Magento 2: Turn the menus on per grid](docs/settings.png)
*Turn the menus on per grid* Cart and catalog rule menus each have their own switch, both off after install. By default one action may change up to 50 rules, and each action is logged to a file.

![Promo Mass Actions for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## What it does not do

- It does not apply catalog rules. Click **Apply Rules** after your changes, or let the indexer do it if it runs on "Update by Schedule".
- It does not bulk edit discount amounts, dates, websites or customer groups.
- There is no undo. A deleted rule is gone, together with its coupons.
- It does not change the coupon list inside a cart rule. That grid already has a Delete action in Magento: filter Used = No, Select All, then Delete.
- It has not been tested on Adobe Commerce with content staging, where these grids are replaced by scheduled updates.
- It adds nothing to the storefront and sends no data anywhere.

## Settings

Stores > Configuration > M-Connect Media > Promo Mass Actions. All settings are global (default scope). Both rule types are off after install.

| Setting | Config path | Default |
|---|---|---|
| Cart Price Rules: Enabled | `mconnect_promo_mass_actions/cart_rules/enabled` | `0` |
| Catalog Price Rules: Enabled | `mconnect_promo_mass_actions/catalog_rules/enabled` | `0` |
| Maximum Rules Per Action | `mconnect_promo_mass_actions/general/max_items` | `50` |
| Log Actions | `mconnect_promo_mass_actions/general/log_actions` | `1` |

With a rule type set to No, its grid looks exactly like core Magento and the module's URLs for that type refuse the request.

Admin role resources (System > Permissions > User Roles > Role Resources):

| Resource | Found under |
|---|---|
| Mass Enable / Disable Cart Price Rules | Marketing > Promotions > Cart Price Rules |
| Mass Delete Cart Price Rules | Marketing > Promotions > Cart Price Rules |
| Duplicate Cart Price Rules | Marketing > Promotions > Cart Price Rules |
| Mass Enable / Disable Catalog Price Rules | Marketing > Promotions > Catalog Price Rule |
| Mass Delete Catalog Price Rules | Marketing > Promotions > Catalog Price Rule |
| Duplicate Catalog Price Rules | Marketing > Promotions > Catalog Price Rule |
| M-Connect Promo Mass Actions | Stores > Settings > Configuration |

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9. The changes in 1.0.1: 2.4.8 only |
| PHP | 7.4 or later (any version your Magento release supports) |
| Modules | `Magento_Backend`, `Magento_Config`, `Magento_Rule`, `Magento_SalesRule`, `Magento_CatalogRule` |

## Install with Composer

```bash
composer config repositories.magento2-promo-mass-actions vcs https://github.com/mcsventures/magento2-promo-mass-actions
composer require mconnect/module-promo-mass-actions:^1.0
bin/magento module:enable Mconnect_PromoMassActions
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/PromoMassActions`, then run the same `bin/magento` commands as above.

## Check that it works

1. Switch the actions on:

```bash
bin/magento module:status Mconnect_PromoMassActions
bin/magento config:set mconnect_promo_mass_actions/cart_rules/enabled 1
bin/magento config:set mconnect_promo_mass_actions/catalog_rules/enabled 1
bin/magento cache:flush
```

2. Open **Marketing > Cart Price Rules**. The first column now has checkboxes and the Actions menu lists Enable, Disable, Delete and Duplicate.

3. Tick one test rule, choose **Duplicate**, click Submit and confirm. A new inactive rule named "<name> (copy)" appears. Check it in the database:

```bash
mysql -e "SELECT rule_id, name, is_active, times_used FROM salesrule ORDER BY rule_id DESC LIMIT 3" your_database
```

4. Open **Marketing > Catalog Price Rule**, tick an active rule and choose **Disable**. After the page reloads you see "1 rule(s) disabled." and the Apply Rules notice. Click **Apply Rules** to update prices.

5. Read the log:

```bash
tail -n 5 var/log/mconnect_promo_mass_actions.log
```

## Uninstall

```bash
bin/magento module:disable Mconnect_PromoMassActions
composer remove mconnect/module-promo-mass-actions
bin/magento setup:upgrade
bin/magento cache:flush
```

The module has no database tables. Your rules, including copies made with it, stay as they are.

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-promo-mass-actions/issues).

M-Connect Media builds and maintains Magento 2 stores and extensions. If you want a review of the custom code that touches your promotions and checkout, or someone to look after the store month to month, see our [Magento code audit](https://www.mconnectmedia.com/magento-code-audit), [Magento support plans](https://www.mconnectmedia.com/magento-support-services) or [contact us](https://www.mconnectmedia.com/contact).

Need scheduled promotions or a bulk edit for discount amounts? Our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can build it.

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit), [product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)
- Category Mass Assign: [GitHub](https://github.com/mcsventures/magento2-category-mass-assign), [product page](https://www.mconnectmedia.com/magento-2-category-mass-assign.html)
- Admin Action Log: [GitHub](https://github.com/mcsventures/magento2-admin-action-log), [product page](https://www.mconnectmedia.com/magento-2-admin-action-log.html)
- Group Minimum Order: [GitHub](https://github.com/mcsventures/magento2-group-minimum-order), [product page](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)
- Store Health Check: [GitHub](https://github.com/mcsventures/magento2-store-health-check), [product page](https://www.mconnectmedia.com/magento-2-store-health-check.html)

All our Magento 2 extensions: [https://www.mconnectmedia.com/magento-2-extensions.html](https://www.mconnectmedia.com/magento-2-extensions.html)

## License

MIT. See [LICENSE](LICENSE).
