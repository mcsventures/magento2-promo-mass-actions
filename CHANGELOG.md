# Changelog

## 1.0.0 - 2026-12-29
- First release.
- Marketing > Cart Price Rules grid: checkbox column, Select All, and the mass actions Enable, Disable, Delete and Duplicate.
- Marketing > Catalog Price Rule grid: the same four mass actions. Enable, Disable and Delete set the core `catalog_rules_dirty` flag, so the grid shows the usual Apply Rules notice.
- Every action asks for confirmation and posts with the admin form key.
- Duplicate creates an inactive copy named "<name> (copy)" with the same conditions, actions, websites, customer groups and (cart rules) store labels. A Specific Coupon copy gets a new code ending in `-COPY`.
- A rule with a condition Magento cannot load (its extension was removed) keeps that condition on Disable. Enable and Duplicate refuse it with a message.
- One admin role resource per action and rule type.
- Maximum rules per action (default 50).
- Optional log of each action in `var/log/mconnect_promo_mass_actions.log`.
- Both rule types are off by default and switch on in Stores > Configuration > M-Connect Media > Promo Mass Actions.
