# Restrict access by group (roles)

By default everybody who can open the configuration screen sees and edits every configuration. With the `group_roles`
option, access is decided **group by group** (the `group` field of a configuration) with roles managed by the
`2lenet/credential-bundle` package.

## Enabling

```yaml
# config/packages/lle_config.yaml
lle_config:
    group_roles: true # default: false (everything allowed)
```

The bundle works without that package while the option is disabled. To use the option, install it:

```bash
composer require 2lenet/credential-bundle
```

The SecurityBundle is needed too: without it, the option refuses everything.

## Roles

| Role                                      | Effect                                                           |
|-------------------------------------------|------------------------------------------------------------------|
| `ROLE_CONFIG_ACTION_SHOW_GROUP_<GROUP>`   | The group is visible, in read only.                              |
| `ROLE_CONFIG_ACTION_EDIT_GROUP_<GROUP>`   | The values of the group can be edited (implies SHOW).            |
| `ROLE_CONFIG_ACTION_SECRET_GROUP_<GROUP>` | Passwords of the group can be read (SHOW) or edited (with EDIT). |
| `ROLE_CONFIG_ACTION_SHOW_ALL`             | Same as SHOW, for every group.                                   |
| `ROLE_CONFIG_ACTION_EDIT_ALL`             | Same as EDIT, for every group.                                   |
| `ROLE_CONFIG_ACTION_SECRET_ALL`           | Same as SECRET, for every group.                                 |

`<GROUP>` is the group name in upper case, slugged with `_` as separator: `Saferpay` becomes `SAFERPAY`,
`Payment Service` becomes `PAYMENT_SERVICE`.

Accents and separators are dropped by the slug, so groups whose names only differ by them **share their roles**:
`Généralités` and `Generalites`, or `Payment-Service` and `Payment Service`. A group named with symbols only (`***`)
has an empty slug: it gets no group role and is only reached by the `*_ALL` roles.

## Rules

- `EDIT` implies `SHOW`.
- `SECRET` alone does **not** make a group visible: the group also needs `SHOW` or `EDIT`.
- A **Password** configuration is masked (`••••••••`) and never sent in the HTML without `SECRET`. With `SECRET` and
  `SHOW` it is revealed on click, in read only. Editing it requires `EDIT` **and** `SECRET`.
- A group without any role is not listed, and its configurations answer "not found" on a direct URL. The in-place edit
  of such a configuration answers 400 (bad request), not 403: the existence of the configuration is not revealed.
- Deleting a configuration needs the same rights as editing its value (`EDIT`, plus `SECRET` for a Password).
- Writes are checked on the server too: only the value field of the configuration type can change, with the rights
  above. A refused change is not saved: a configuration cannot be moved to another group, a Password cannot be turned
  into another type, and no other field of the entity can be written from the screen.

Do not add these roles to `role_hierarchy`: they are managed in the credential screen.

## Declaring the roles

The roles are created by the warm-up of the credential package, one set per group found in the configuration table:

```bash
bin/console lle:credential:warmup
```

Run it again when a new group appears. The warm-up creates nothing while the option is disabled. Then grant the roles
to your groups in the credential screen. `ROLE_SUPER_ADMIN` gets everything.

The screen itself still needs the usual `ROLE_CONFIG_INDEX`, `ROLE_CONFIG_SHOW` and `ROLE_CONFIG_EDIT` credentials.
