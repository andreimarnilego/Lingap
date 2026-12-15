# Resident Accounts and Family Representative Roles

## What changed

The admin Residents page now has two submodules with separate tables:

- **All residents** shows only resident identity and residency details: name, birth date and calculated age, place of birth, sex/gender, civil status, citizenship, complete address, date moved in and calculated length of stay, tenure, and household head/landlord. Admins can add or edit these records from this view. Adding a resident here does not create a Lingap login account.
- **Lingap Accounts** shows account name, contact details, ID photo, role, registration date, status, and account actions. Admins can change the roles of approved accounts here.

Newly registered accounts continue to use the `resident` role by default. Admins can assign approved accounts either `resident` or `family_rep` (displayed as **Family Representative**). Admin accounts are not part of this role selector.

Family Representatives retain access to resident features, including aid requests and profile management. They are the only accounts eligible for **new** relief stubs. Existing stub recipients are migrated to Family Representative so their distribution records are preserved. If a Family Representative is later changed to Resident, their existing stubs remain available in the distribution management page, but they are not eligible for new stubs.

Resident identity and residency information is entered by admins through **Add resident** or **Edit details** in the All residents view. It includes name parts, date/place of birth, sex/gender, civil status, citizenship, address components, move-in month, tenure, and household head/landlord. Existing accounts are copied into the directory when the schema is applied; any additional details remain blank until an admin enters them. Age and length of stay are calculated rather than stored.

## How the change is implemented

- `admin/users.php` supplies the two submodules, shows ID photos, and submits role changes.
- `admin/resident-details.php` is the admin-only form for adding/editing resident directory records; it does not create login credentials.
- `assets/css/admin.css` styles the submodule navigation, ID thumbnails, and role selector.
- `database/lingap_setup.sql` creates and backfills the resident directory, adds its admin-only search/save routines, and supports role-aware account workflows.
- `database/lingap_stub.sql` preserves existing stub recipients as Family Representatives, lists existing stub holders even if their role later changes, and restricts new stub generation to approved Family Representatives.

## Applying the database changes

Back up the database before applying schema changes. Run the scripts in this order:

1. Run the project's original schema setup, if this is a new database.
2. Run the complete `database/lingap_setup.sql` script as the database administrator.
3. Run the complete `database/lingap_stub.sql` script as the database administrator.

The stub script depends on the users table, roles, and audit function created by `lingap_setup.sql`. Apply both scripts before deploying or using the updated admin page; otherwise the new role procedure or query output will be missing.

## Verifying after deployment

1. Open **Residents → All residents** and confirm resident details and ID photo previews appear.
2. Select **Add resident**, save valid identity and residency details, and confirm the record appears in All residents but not Lingap Accounts.
3. Select **Edit details**, save valid data, then confirm the row shows the updates and calculates age and length of stay.
4. Open **Residents → Lingap Accounts** and confirm approved accounts have a role selector.
5. Change an approved account to **Family Representative**, save, and confirm the selected role remains after reload.
6. Confirm that account can still use resident pages and appears among approved representatives for relief distributions.
7. Generate stubs and confirm only approved Family Representatives are eligible; confirm existing stub recipients remain visible in their distributions.
8. Change an account back to **Resident** and confirm it is no longer eligible for new stubs.
