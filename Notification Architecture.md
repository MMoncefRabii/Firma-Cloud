# Notification architecture: event, policy, and presentation

This document describes the notification behavior implemented in the current
application and the reasons for the principal design choices.

## 1. What happened? — event definition

### Implemented answer

Each `Notification` stores a message, creation time, read state, structured
`eventType`, `category`, and `severity`, plus an optional link to a related
reservation or product.

| Event | Trigger and recipient | Severity |
|---|---|---|
| Record created, updated, or deleted | Doctrine `onFlush`; authenticated actor | Low |
| Reservation created | Reservation workflow; equipment owner | Medium |
| Reservation accepted or rejected | Owner changes status; requester | Medium |
| Reservation cancelled | Requester cancels; equipment owner | Medium |
| Reserved equipment becomes unavailable | Equipment deletion; affected requester | Medium |
| Purchase created | Checkout creates each order line; seller | Medium |
| Product stock reaches zero | Product stock change; seller | Critical |
| Stock reaches a cart holder's quantity | Product stock change; affected cart holder | Medium |

The generic lifecycle event types are `record.created`, `record.updated`, and
`record.deleted`. Notification records are excluded from those generic events
to prevent notices from generating further notices. Generic reservation CRUD
notices are only emitted when the actor is a reservation requester or equipment
owner. Named reservation, purchase, equipment, and stock events use their own
event types and categories.

### Why these choices

- Stable event types and categories support future filtering and delivery
  policies without parsing the human-readable message.
- Low severity keeps routine CRUD activity distinct from medium reservation
  and cart notices and critical zero-stock events.
- The product's zero-stock marker suppresses repeat alerts until stock recovers.
- Each persistent cart row tracks whether its low-stock notice has been sent;
  it can notify again after stock recovers or the cart quantity changes.

## 2. Who should know? — recipient policy

### Implemented answer

- Generic create/update/delete notices go to the authenticated user performing
  the operation.
- Reservation notices go to the equipment owner or requester according to the
  event: owner on creation/cancellation, requester on acceptance/rejection.
- Purchase notices go to the seller of each purchased product. The buyer also
  receives the generic CRUD notice for order records.
- Zero-stock notices and the existing alert email go to the seller.
- Cart threshold notices go to authenticated users whose persistent cart
  contains that product and whose requested quantity is at least the available
  stock.
- Equipment-unavailable notices go to users who had reserved the equipment.

### Why these choices

- Actor-directed CRUD notices confirm activity to the person who performed it.
- Reservation and marketplace changes affect other users, so these workflows
  target the users who need to act or be informed instead of broadcasting
  globally.
- Session-only carts cannot be enumerated when another user's purchase changes
  stock. Persisting authenticated users' product and quantity in `CartItem`
  makes those recipients discoverable.
- Anonymous carts have no account to receive a persistent in-app notice, so
  the cart stock-notice policy applies to authenticated users.

## 3. Where is it stored and shown? — record and UI

### Implemented answer

Notifications are stored in the `notification` table. They are shown in the
notification dropdown in the front-office and back-office base layouts and on
the full notification page at `/notifications/`.

The four base layouts use the shared
[`_notification_items.html.twig`](./templates/components/_notification_items.html.twig)
partial for notification rows. The dropdown shows up to five recent records;
the unread badge counts all unread records. The full page loads the user's
notification list and offers its read/delete actions.

Each layout calls the `notification_data()` Twig function once when rendering.
For an authenticated user, the function fetches the latest five records and
the unread count. The notification index passes its already-loaded list, which
the function reuses instead of querying the repository again. Anonymous
visitors receive empty data without database queries. Requests that do not
render one of these Twig layouts do not call the function.

### Why these choices

- A shared rows partial keeps notification content and severity styling
  consistent across layout variants.
- Layout-specific dropdown shells remain in their base templates because the
  surrounding navigation differs; only the repeated row content is shared.
- The lazy Twig function defers reads until a template needs notification data,
  avoiding controller-event queries on redirects, API responses, and other
  non-rendered responses.
- The dropdown fetches only five recent records, while a separate count query
  provides the complete unread badge total without loading full history.

## Implementation references

- Entity and event values: [`Notification.php`](./src/Entity/Notification.php)
- Generic CRUD and stock rules: [`NotificationLifecycleListener.php`](./src/EventListener/NotificationLifecycleListener.php)
- Lazy template data: [`NotificationExtension.php`](./src/Twig/NotificationExtension.php)
- Latest and unread queries: [`NotificationRepository.php`](./src/Repository/NotificationRepository.php)
- Persistent carts: [`CartItem.php`](./src/Entity/CartItem.php) and [`CartTrackingService.php`](./src/Service/CartTrackingService.php)
- Full notification page: [`NotificationsController.php`](./src/Controller/NotificationsController.php)
