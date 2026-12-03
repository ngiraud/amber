---
paths:
  - 'app/Http/**'
  - 'app/ViewModels/**'
  - 'routes/**'
---

# HTTP and Inertia

## Controllers only translate
A controller reads the request, calls an action, and answers. No business rule, no transaction, no write to a model. A single operation that does not fit the resource methods gets its own invokable controller: `ToggleProjectStatusController`.

## No authorization layer
The app has one local user. Do not add policies, `->can()` or an `authorize()` method. Guard a business state in the action instead, with a domain exception.

## Form Requests
Write rules as arrays, with `Rule::` classes for anything beyond a keyword. Name the class after the operation. A request may expose a typed getter (`getTimeRange()`) so that the controller never parses input.

## Props
- Models reach the front through an API Resource: `SessionResource::make($session)`, never a raw model nor `new`.
- The figures and lists of a page live in a ViewModel implementing `ProvidesInertiaProperty` (one prop) or `ProvidesInertiaProperties` (several).
- Use `Inertia::defer()` for what is slow and `Inertia::optional()` for what is only needed on demand. Props shared by `HandleInertiaRequests` are computed on every visit: keep them lazy and cheap.

## Flash messages
Call `Inertia::flash('success', __('app.…'))` on its own line, then return the redirect.
