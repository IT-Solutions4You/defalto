# Api changelog

## 1.0 - 2026-12-01

- New API for the customer portal: secure sign-in of portal contacts with expiring sessions and protection against password guessing.
- Customers see only their own records and the fields enabled in Settings → Customer Portal; records of other customers are never returned.
- Customers can list, view, create and edit records where the portal settings allow it, read and add comments, view their profile and change their password.
- Portal calls run under a dedicated non-administrator CRM user, so the portal is also limited by its CRM profile.
